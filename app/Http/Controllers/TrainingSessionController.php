<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasAutonbr;
use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\MsCompany;
use App\Models\MsLndPlaces;
use App\Models\MsLndTrainingDetail;
use App\Models\MsLndTrainingQuota;
use App\Models\MsLndTrainingSchedule;
use App\Models\MsTrainingEvent;
use App\Models\StoGrading;
use App\Models\StoSubGradingJobLevel;
use App\Models\TrLndTrainingRegistration;
use App\Models\User;
use App\Services\TrainingWaitlistNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Vinkla\Hashids\Facades\Hashids;

class TrainingSessionController extends Controller
{
    use HasAutonbr;
    use UploadsToGcs;

    protected const POSTER_FOLDER = 'att-training';

    protected const DETAIL_DOCTYPE = 'TSC';
    protected const SCHEDULE_DOCTYPE = 'TSD';

    protected const ALLOWED_STATUS_TRANSITIONS = [
        'DRAFT' => ['PUBLISHED', 'CANCELLED'],
        'PUBLISHED' => ['CLOSED', 'CANCELLED'],
        // CLOSED -> PUBLISHED is "Reopen registration"; scheduleStatus() only
        // honours it while the event has not started yet.
        'CLOSED' => ['PUBLISHED'],
        'CANCELLED' => [],
    ];

    /**
     * ms_lnd_training_schedule.status is varchar(1) — the DRAFT/PUBLISHED/
     * CLOSED/CANCELLED lifecycle is stored as single-letter codes and
     * translated back to full words at this controller's boundary so the
     * rest of the code (validation, JS, badges) keeps speaking full words.
     */
    protected const STATUS_CODE_MAP = [
        'DRAFT' => 'D',
        'PUBLISHED' => 'P',
        'CLOSED' => 'C',
        'CANCELLED' => 'X',
    ];

    protected const STATUS_LABEL_MAP = [
        'D' => 'DRAFT',
        'P' => 'PUBLISHED',
        'C' => 'CLOSED',
        'X' => 'CANCELLED',
    ];

    private function resolveTraining(string $hash): MsTrainingEvent
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        return MsTrainingEvent::findOrFail($id);
    }

    /**
     * Company/user scoping for schedule & quota setup follows the same
     * group_cpny_id partition used across the rest of the app (Personnel,
     * ApprovalDashboard, etc.) — an HR admin in group JKT may only quota
     * JKT-group companies.
     */
    private function userGroupCpnyId(): string
    {
        return strtoupper(trim((string) Auth::user()?->group_cpny_id));
    }

    /**
     * Headers (one per Add-Schedule batch) for this training, with their
     * dates (details) and each date's own quota eager loaded.
     */
    private function scheduleQuery($trainingId)
    {
        return MsLndTrainingDetail::where('training_id', $trainingId)
            ->with(['details' => fn ($q) => $q->orderBy('schedule_date'), 'details.quota'])
            ->orderBy('job_level');
    }

    /**
     * Flatten header + details into one row per date — same shape the
     * frontend already groups by job_level, just now `id` refers to the
     * date's own detail row (what Edit/Publish/Close/Cancel act on),
     * while `training_detail_id` is the shared batch code.
     */
    private function decorateSchedules($headers)
    {
        $levelLabels = StoGrading::labelsFor($headers->pluck('job_level'));

        $allDetails = $headers->flatMap(fn ($h) => $h->details);

        $speakerUsernames = $allDetails->flatMap(fn ($d) => $this->splitMulti($d->training_speaker_username))->unique()->values();
        $speakerNames = $speakerUsernames->isEmpty()
            ? collect()
            : User::whereIn('username', $speakerUsernames)->pluck('name', 'username');

        $placeIds = $allDetails->pluck('places_id')->filter()->unique();
        $placeNames = $placeIds->isEmpty()
            ? collect()
            : MsLndPlaces::whereIn('places_id', $placeIds)->pluck('places_name', 'places_id');

        $cpnyIds = $allDetails->flatMap(fn ($d) => $d->quota->pluck('cpny_id'))->unique();
        $cpnyNames = $cpnyIds->isEmpty()
            ? collect()
            : MsCompany::whereIn('cpny_id', $cpnyIds)->pluck('cpny_name', 'cpny_id');

        // One signed URL per distinct poster object, not per date row —
        // several dates in a batch share the same header->training_poster.
        $posterUrls = $headers->pluck('training_poster')->filter()->unique()
            ->mapWithKeys(fn ($path) => [$path => $this->gcsSignedUrl($path)]);

        $usedBySchedule = $this->seatsUsedBySchedule($allDetails->pluck('schedule_id')->all());
        $appliedBySchedule = $this->appliedBySchedule($allDetails->pluck('schedule_id')->all());

        $rows = collect();

        foreach ($headers as $header) {
            foreach ($header->details as $detail) {
                $rows->push([
                    'id' => $detail->id,
                    'schedule_id' => $detail->schedule_id,
                    'training_detail_id' => $header->training_detail_id,
                    'training_id' => $header->training_id,
                    'job_level' => $header->job_level,
                    'grade_name' => $levelLabels[$header->job_level] ?? $header->job_level,
                    'training_detail_name' => $header->training_detail_name,
                    'training_poster' => $header->training_poster,
                    'training_poster_url' => $header->training_poster ? ($posterUrls[$header->training_poster] ?? null) : null,
                    'is_ext_speaker' => (bool) $header->is_ext_speaker,
                    'schedule_date' => $detail->schedule_date?->format('Y-m-d'),
                    'start_time' => $detail->schedule_start_time,
                    'end_time' => $detail->schedule_end_time,
                    'mode' => $detail->training_mode,
                    'places_id' => $detail->places_id,
                    'places_name' => $detail->places_id ? ($placeNames[$detail->places_id] ?? $detail->places_id) : null,
                    'platform' => $detail->training_platform,
                    'meeting_link' => $detail->training_meeting_link,
                    'training_speaker_username' => $detail->training_speaker_username,
                    'training_speaker_name' => $this->refreshSpeakerNames($detail->training_speaker_username, $detail->training_speaker_name, $speakerNames),
                    'training_ext_speaker_name' => $detail->training_ext_speaker_name,
                    'registration_deadline' => $detail->registration_deadline,
                    'published_datetime' => $detail->published_datetime?->format('Y-m-d\TH:i'),
                    'status' => self::STATUS_LABEL_MAP[$detail->status] ?? $detail->status,
                    'quota' => $detail->quota->map(fn ($q) => [
                        'cpny_id' => $q->cpny_id,
                        'cpny_name' => $cpnyNames[$q->cpny_id] ?? $q->cpny_id,
                        'quota_pax' => $q->quota_pax,
                        'used' => $usedBySchedule[$detail->schedule_id][$q->cpny_id] ?? 0,
                        'applied' => $appliedBySchedule[$detail->schedule_id][$q->cpny_id] ?? 0,
                    ]),
                    'quota_total' => $detail->quota->sum('quota_pax'),
                ]);
            }
        }

        return $rows->sortBy('schedule_date')->values();
    }

    public function show($hash)
    {
        $training = $this->resolveTraining($hash);

        $headers = $this->scheduleQuery($training->training_id)->get();
        $decorated = $this->decorateSchedules($headers);

        $levels = $decorated->groupBy('job_level')->map(function ($rows, $jobLevel) {
            return [
                'job_level' => $jobLevel,
                'grade_name' => $rows->first()['grade_name'],
                'schedule_count' => $rows->count(),
                'status_counts' => $rows->countBy('status'),
            ];
        })->values();

        return response()->json([
            'training' => $training,
            'levels' => $levels,
        ]);
    }

    public function manage($hash)
    {
        $training = $this->resolveTraining($hash);

        return view('pages.master_training.sessions', [
            'training' => $training,
            'hash' => $hash,
        ]);
    }

    public function schedules($hash)
    {
        $training = $this->resolveTraining($hash);

        $headers = $this->scheduleQuery($training->training_id)->get();

        return response()->json([
            'data' => $this->decorateSchedules($headers),
        ]);
    }

    /**
     * Single date, re-fetched fresh from the DB for the Edit modal — avoids
     * trusting the browser's cached `allSchedules` list, which can go stale
     * (e.g. another admin updated it since this page's last load).
     */
    public function editSchedule($id)
    {
        $detail = MsLndTrainingSchedule::with(['schedule', 'quota'])->findOrFail($id);
        $header = $detail->schedule;
        $header->setRelation('details', collect([$detail]));

        $row = $this->decorateSchedules(collect([$header]))->first();
        $row['job_level'] = $this->normalizeJobLevel($row['job_level'] ?? '');

        return response()->json([
            'data' => $row,
        ]);
    }

    /**
     * Rules for creating a batch: one level, one batch name, one shared
     * speaker-source toggle, and one-or-more dates. Quota is entered once
     * and applied to every date in the batch (each date still tracks its
     * own quota independently from there on).
     */
    private function batchRules(Request $request): array
    {
        // schedule_date is date-only, so a plain before_or_equal:schedule_date
        // would reject any published_datetime with a time-of-day on the event
        // date itself (it'd compare against that date's midnight). Compare
        // against end-of-day instead.
        $publishedBeforeSchedule = function ($attribute, $value, $fail) use ($request) {
            if (!preg_match('/^dates\.(\d+)\.published_datetime$/', $attribute, $m)) {
                return;
            }

            $scheduleDate = $request->input("dates.{$m[1]}.schedule_date");

            if (!$scheduleDate) {
                return;
            }

            if (Carbon::parse($value)->greaterThan(Carbon::parse($scheduleDate)->endOfDay())) {
                $fail('Publish date/time must be on or before the training date.');
            }
        };

        return [
            'job_level' => 'required|array|min:1',
            'job_level.*' => 'required|string|max:50',
            'training_detail_name' => 'required|string|max:255',
            'training_poster' => 'nullable|image|max:5120',
            'is_ext_speaker' => 'required|boolean',
            'dates' => 'required|array|min:1',
            'dates.*.schedule_date' => 'required|date|after_or_equal:today',
            'dates.*.start_time' => 'required|date_format:H:i',
            'dates.*.end_time' => 'required|date_format:H:i|after:dates.*.start_time',
            'dates.*.mode' => 'required|in:ONLINE,OFFLINE,HYBRID',
            'dates.*.places_id' => 'required_if:dates.*.mode,OFFLINE,HYBRID|nullable|string|max:20',
            'dates.*.platform' => 'nullable|string|max:100',
            'dates.*.meeting_link' => 'nullable|string|max:255',
            'dates.*.registration_deadline' => 'nullable|date|after_or_equal:today|before_or_equal:dates.*.schedule_date',
            // When set, the schedule auto-publishes at this moment instead of
            // sitting in DRAFT until someone clicks Publish (see
            // training:publish-scheduled). Left blank, nothing changes —
            // DRAFT stays DRAFT until a manual publish, same as before this
            // field existed.
            'dates.*.published_datetime' => ['nullable', 'date_format:Y-m-d\TH:i', $publishedBeforeSchedule],
            'dates.*.speaker_username' => 'nullable|array|max:3',
            'dates.*.speaker_username.*' => 'nullable|string|max:50',
            'dates.*.speaker_name' => 'nullable|array|max:3',
            'dates.*.speaker_name.*' => 'nullable|string|max:80',
            'dates.*.ext_speaker_name' => 'nullable|array|max:3',
            'dates.*.ext_speaker_name.*' => 'nullable|string|max:80',
            'quota' => 'required|array|min:1',
            'quota.*.cpny_id' => ['required', 'string', 'max:10', $this->quotaCompanyRule()],
            'quota.*.quota_pax' => 'required|integer|min:0',
        ];
    }

    /**
     * Quota qty is only meaningful for in-person seats. When every date is
     * ONLINE the companies still decide who may register, but nobody needs
     * a qty (stored as 0); any Offline/Hybrid date still needs a real one.
     */
    private function quotaQtyError(Request $request, array $modes): ?\Illuminate\Http\JsonResponse
    {
        $allOnline = !empty($modes) && collect($modes)->every(fn ($m) => $m === 'ONLINE');

        if ($allOnline) {
            return null;
        }

        foreach ((array) $request->input('quota', []) as $row) {
            if ((int) ($row['quota_pax'] ?? 0) < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Quota must be at least 1 for Offline or Hybrid dates',
                ], 422);
            }
        }

        return null;
    }

    /**
     * Rules for editing a single date. Level/batch name/speaker-source are
     * batch-level (editing them here updates the shared header, affecting
     * every other date in the same batch too — that's intentional).
     */
    private function dateRules(Request $request): array
    {
        $publishedBeforeSchedule = function ($attribute, $value, $fail) use ($request) {
            $scheduleDate = $request->input('schedule_date');

            if (!$scheduleDate) {
                return;
            }

            if (Carbon::parse($value)->greaterThan(Carbon::parse($scheduleDate)->endOfDay())) {
                $fail('Publish date/time must be on or before the training date.');
            }
        };

        return [
            'job_level' => 'required|array|min:1',
            'job_level.*' => 'required|string|max:50',
            'training_detail_name' => 'required|string|max:255',
            'training_poster' => 'nullable|image|max:5120',
            'is_ext_speaker' => 'required|boolean',
            'schedule_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'mode' => 'required|in:ONLINE,OFFLINE,HYBRID',
            'places_id' => 'required_if:mode,OFFLINE,HYBRID|nullable|string|max:20',
            'platform' => 'nullable|string|max:100',
            'meeting_link' => 'nullable|string|max:255',
            'registration_deadline' => 'nullable|date|after_or_equal:today|before_or_equal:schedule_date',
            'published_datetime' => ['nullable', 'date_format:Y-m-d\TH:i', $publishedBeforeSchedule],
            'speaker_username' => 'nullable|array|max:3',
            'speaker_username.*' => 'nullable|string|max:50',
            'speaker_name' => 'nullable|array|max:3',
            'speaker_name.*' => 'nullable|string|max:80',
            'ext_speaker_name' => 'nullable|array|max:3',
            'ext_speaker_name.*' => 'nullable|string|max:80',
            'quota' => 'required|array|min:1',
            'quota.*.cpny_id' => ['required', 'string', 'max:10', $this->quotaCompanyRule()],
            'quota.*.quota_pax' => 'required|integer|min:0',
        ];
    }

    /**
     * Several group_job_level labels picked in the Level multi-select are
     * stored as one string in job_level (varchar(1000), plenty of room) —
     * no schema change needed. Joined with '|' rather than a comma because
     * the group_job_level labels themselves contain commas (e.g. "Sr.
     * Officer, Officer, Crew"), which would make a comma-joined multi-select
     * string indistinguishable from a single label — every other job_level
     * reader (StoGrading::labelsFor, the registration eligibility gate)
     * knows to split back on '|'.
     */
    private function combineJobLevels(array $levels): string
    {
        return collect($levels)
            ->map(fn ($level) => trim((string) $level))
            ->filter()
            ->unique()
            ->implode('|');
    }

    /**
     * Maps a schedule's stored job_level segments back onto today's live
     * group_job_level text wherever a match exists, so the Edit modal's
     * Level field is backed by the same master data the Create flow reads
     * — not whichever wording happened to be live when this schedule was
     * first saved. hr_ms_sto_subgrading_joblevel.group_job_level is admin-
     * editable free text with no id this schedule can key on, so a label
     * can silently drift (reworded, reordered, re-punctuated) after a
     * schedule is created; left unmatched, the registration eligibility
     * gate (which compares a user's *current* group_job_level against this
     * exact string) could wrongly reject someone whose level clearly
     * belongs to the batch. Matching is done on the *set* of individual
     * level names (case-insensitive, order- and separator-agnostic) rather
     * than an exact string, so "Chief & Supervisor - Ast. Manager" still
     * matches today's "Ast. Manager, Chief & Supervisor". Falls back to the
     * original segment untouched when no current group matches at all
     * (e.g. that group was since removed from master data).
     */
    private function normalizeJobLevel(string $rawJobLevel): string
    {
        $normalizeKey = fn (string $s) => collect(preg_split('/\s*,\s*|\s+-\s+/', $s))
            ->map(fn ($part) => mb_strtolower(trim($part)))
            ->filter()
            ->sort()
            ->values()
            ->implode('|');

        $currentByKey = StoSubGradingJobLevel::where('status', 'A')
            ->where('group_cpny_id', $this->userGroupCpnyId())
            ->whereNotNull('group_job_level')
            ->distinct()
            ->pluck('group_job_level')
            ->mapWithKeys(fn ($group) => [$normalizeKey($group) => $group]);

        return collect(explode('|', $rawJobLevel))
            ->map(fn ($segment) => trim($segment))
            ->filter()
            ->map(fn ($segment) => $currentByKey[$normalizeKey($segment)] ?? $segment)
            ->unique()
            ->implode('|');
    }

    /**
     * A quota row's company must belong to the acting user's own
     * group_cpny_id — mirrors the companySearch() picker scoping so a
     * direct API call can't quota a company outside the admin's group.
     */
    private function quotaCompanyRule()
    {
        $groupCpnyId = $this->userGroupCpnyId();

        return Rule::exists(MsCompany::class, 'cpny_id')->where(function ($query) use ($groupCpnyId) {
            $query->where('status', 'A')->where('group_cpny_id', $groupCpnyId);
        });
    }

    /**
     * Up to 3 internal speakers picked in the Speaker multi-select are
     * stored the same way multi-level is — comma-joined in the existing
     * single varchar columns, username/name kept position-aligned so a
     * name typed free (not picked from the list) simply leaves its
     * username slot blank instead of losing its place.
     *
     * @return array{0: string, 1: string} [usernames_csv, names_csv]
     */
    private function combineSpeakers(array $usernames, array $names): array
    {
        $pairs = [];
        $count = max(count($usernames), count($names));

        for ($i = 0; $i < $count; ++$i) {
            $name = trim((string) ($names[$i] ?? ''));
            if ($name === '') {
                continue;
            }

            $pairs[] = [trim((string) ($usernames[$i] ?? '')), $name];
        }

        $pairs = array_slice($pairs, 0, 3);

        // Names joined with ", " (not just ",") since some readers of
        // training_speaker_name (e.g. TrainingRegistrationController's
        // display fields) use the raw stored value directly rather than
        // going through decorateSchedules()'s refreshSpeakerNames() —
        // the space is purely cosmetic and every position-aligned re-split
        // downstream (explode(',', ...) + trim) still lines up correctly.
        return [
            implode(',', array_column($pairs, 0)),
            implode(', ', array_column($pairs, 1)),
        ];
    }

    /**
     * Up to 3 external speaker names, comma-joined the same way — these
     * have no username to stay aligned with, so blanks/duplicates are
     * simply dropped. Joined with ", " (every reader downstream re-splits
     * on plain "," and trims each piece, so the space is purely cosmetic —
     * it just saves every display call site from reformatting this raw
     * field the way StoGrading::labelsFor()/refreshSpeakerNames() already
     * do for job_level and internal speakers).
     */
    private function combineExtSpeakers(array $names): string
    {
        return collect($names)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->take(3)
            ->implode(', ');
    }

    /**
     * "At least one speaker" used to be a required_if validation rule, but
     * an array can't express "at least one non-empty element" that way —
     * checked here instead, after $request->validate() confirms the shape.
     * An internal speaker's username (when present, i.e. picked from the
     * list rather than typed free) must still belong to the acting user's
     * own group_cpny_id, mirroring speakerSearch()'s picker scoping.
     *
     * @return string|null an error message, or null if the selection is valid
     */
    private function validateSpeakerSelection(array $usernames, array $names, array $extNames, bool $isExtSpeaker): ?string
    {
        if ($isExtSpeaker) {
            $hasExt = collect($extNames)->map(fn ($n) => trim((string) $n))->filter()->isNotEmpty();

            return $hasExt ? null : 'At least one external speaker name is required.';
        }

        $hasSpeaker = collect($names)->map(fn ($n) => trim((string) $n))->filter()->isNotEmpty();
        if (!$hasSpeaker) {
            return 'At least one speaker is required.';
        }

        $pickedUsernames = collect($usernames)->map(fn ($u) => trim((string) $u))->filter()->unique();
        if ($pickedUsernames->isNotEmpty()) {
            $validCount = User::whereIn('username', $pickedUsernames)
                ->where('group_cpny_id', $this->userGroupCpnyId())
                ->count();

            if ($validCount !== $pickedUsernames->count()) {
                return 'One or more selected speakers are not available in your company group.';
            }
        }

        return null;
    }

    /**
     * Small comma-list helper shared with StoGrading::labelsFor's job_level
     * handling — trims each piece and drops empties, but (unlike
     * combineSpeakers) does not preserve position, since callers here only
     * need the distinct set of values, not an aligned pair.
     */
    private function splitMulti(?string $raw): \Illuminate\Support\Collection
    {
        return collect(explode(',', (string) $raw))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values();
    }

    /**
     * decorateSchedules()'s per-detail speaker display name: refreshed from
     * the User table wherever a position has a real username (in case that
     * user's name changed since), falling back to the name stored at
     * save-time for free-typed positions (blank username) or usernames no
     * longer found.
     */
    private function refreshSpeakerNames(?string $usernamesCsv, ?string $namesCsv, \Illuminate\Support\Collection $speakerNameLookup): ?string
    {
        if (!$usernamesCsv) {
            return $namesCsv;
        }

        $usernames = explode(',', $usernamesCsv);
        $names = explode(',', (string) $namesCsv);

        $refreshed = [];
        foreach ($usernames as $i => $username) {
            $username = trim($username);
            $fallbackName = trim($names[$i] ?? '');
            $resolved = $username !== '' ? ($speakerNameLookup[$username] ?? $fallbackName) : $fallbackName;

            if ($resolved !== '') {
                $refreshed[] = $resolved;
            }
        }

        return $refreshed ? implode(', ', $refreshed) : null;
    }

    private function generateTrainingDetailCode(string $username): string
    {
        $year = (int) Carbon::now()->year;
        $month = Carbon::now()->format('m');

        $auto = $this->nextAutonbr(
            self::DETAIL_DOCTYPE,
            $year,
            $month,
            $username,
            'Training Schedule Batch'
        );

        $yy = substr((string) $year, 2, 2);

        return self::DETAIL_DOCTYPE.$yy.$month.sprintf('%04d', $auto['next']);
    }

    private function generateScheduleDateCode(string $username): string
    {
        $year = (int) Carbon::now()->year;
        $month = Carbon::now()->format('m');

        $auto = $this->nextAutonbr(
            self::SCHEDULE_DOCTYPE,
            $year,
            $month,
            $username,
            'Training Schedule Date'
        );

        $yy = substr((string) $year, 2, 2);

        return self::SCHEDULE_DOCTYPE.$yy.$month.sprintf('%04d', $auto['next']);
    }

    public function storeSchedule(Request $request, $hash)
    {
        $training = $this->resolveTraining($hash);

        $request->validate($this->batchRules($request));

        if ($qtyError = $this->quotaQtyError($request, collect($request->input('dates', []))->pluck('mode')->all())) {
            return $qtyError;
        }

        $isExtSpeaker = $request->boolean('is_ext_speaker');

        foreach ($request->dates as $line => $dateRow) {
            $error = $this->validateSpeakerSelection(
                $dateRow['speaker_username'] ?? [],
                $dateRow['speaker_name'] ?? [],
                $dateRow['ext_speaker_name'] ?? [],
                $isExtSpeaker
            );

            if ($error) {
                $dateNo = $line + 1;

                return response()->json(['success' => false, 'message' => "Date #{$dateNo}: {$error}"], 422);
            }
        }

        DB::connection('pgsql5')->beginTransaction();

        try {
            $user = Auth::user();
            $createdBy = $user->username ?? 'system';

            $trainingDetailId = $this->generateTrainingDetailCode($createdBy);

            $posterPath = $request->hasFile('training_poster')
                ? $this->gcsUpload($request->file('training_poster'), self::POSTER_FOLDER)
                : null;

            $schedule = MsLndTrainingDetail::create([
                'training_detail_id' => $trainingDetailId,
                'training_id' => $training->training_id,
                'training_detail_name' => trim($request->training_detail_name),
                'training_poster' => $posterPath,
                'job_level' => $this->combineJobLevels($request->job_level),
                'is_ext_speaker' => $isExtSpeaker,
                'status' => 'A',
                'created_by' => $createdBy,
            ]);

            $quotaRows = $request->input('quota', []);

            foreach ($request->dates as $line => $dateRow) {
                $deadline = !empty($dateRow['registration_deadline'])
                    ? $dateRow['registration_deadline']
                    : max(Carbon::parse($dateRow['schedule_date'])->subDays(3), Carbon::today())->toDateString();

                $isOffsite = in_array($dateRow['mode'], ['OFFLINE', 'HYBRID'], true);

                if ($isExtSpeaker) {
                    $speakerUsername = null;
                    $speakerName = null;
                    $extSpeakerName = $this->combineExtSpeakers($dateRow['ext_speaker_name'] ?? []) ?: null;
                } else {
                    [$speakerUsername, $speakerName] = $this->combineSpeakers($dateRow['speaker_username'] ?? [], $dateRow['speaker_name'] ?? []);
                    $speakerUsername = $speakerUsername ?: null;
                    $speakerName = $speakerName ?: null;
                    $extSpeakerName = null;
                }

                $detail = MsLndTrainingSchedule::create([
                    'schedule_id' => $this->generateScheduleDateCode($createdBy),
                    'training_id' => $training->training_id,
                    'training_detail_id' => $trainingDetailId,
                    'schedule_date' => $dateRow['schedule_date'],
                    'schedule_start_time' => $dateRow['start_time'],
                    'schedule_end_time' => $dateRow['end_time'],
                    'places_id' => $isOffsite ? ($dateRow['places_id'] ?? null) : null,
                    'training_mode' => $dateRow['mode'],
                    'training_platform' => $dateRow['platform'] ?? null,
                    'training_meeting_link' => $dateRow['meeting_link'] ?? null,
                    'registration_deadline' => $deadline,
                    'training_speaker_username' => $speakerUsername,
                    'training_speaker_name' => $speakerName,
                    'training_ext_speaker_name' => $extSpeakerName,
                    'published_datetime' => $dateRow['published_datetime'] ?? null,
                    'status' => self::STATUS_CODE_MAP['DRAFT'],
                    'created_by' => $createdBy,
                ]);

                $this->syncQuota($detail, $quotaRows, $training->training_id, $trainingDetailId, $createdBy);
            }

            DB::connection('pgsql5')->commit();

            return response()->json([
                'success' => true,
                'data' => $schedule,
                'message' => count($request->dates) > 1
                    ? count($request->dates).' schedules berhasil disimpan'
                    : 'Schedule berhasil disimpan',
            ]);
        } catch (\Throwable $e) {
            DB::connection('pgsql5')->rollBack();

            \Illuminate\Support\Facades\Log::error('Training schedule store failed', [
                'training_id' => $training->training_id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan schedule',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateSchedule(Request $request, $id)
    {
        $detail = MsLndTrainingSchedule::findOrFail($id);

        if ($detail->status !== self::STATUS_CODE_MAP['DRAFT']) {
            $currentLabel = self::STATUS_LABEL_MAP[$detail->status] ?? $detail->status;

            return response()->json([
                'success' => false,
                'message' => "Schedule berstatus {$currentLabel} tidak dapat diubah — hanya schedule berstatus DRAFT yang dapat diedit",
            ], 422);
        }

        $schedule = MsLndTrainingDetail::where('training_detail_id', $detail->training_detail_id)->firstOrFail();

        $request->validate($this->dateRules($request));

        if ($qtyError = $this->quotaQtyError($request, [$request->input('mode')])) {
            return $qtyError;
        }

        $isExtSpeaker = $request->boolean('is_ext_speaker');

        $error = $this->validateSpeakerSelection(
            $request->input('speaker_username', []),
            $request->input('speaker_name', []),
            $request->input('ext_speaker_name', []),
            $isExtSpeaker
        );

        if ($error) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        DB::connection('pgsql5')->beginTransaction();

        try {
            $user = Auth::user();
            $updatedBy = $user->username ?? 'system';

            $scheduleUpdate = [
                'job_level' => $this->combineJobLevels($request->job_level),
                'training_detail_name' => trim($request->training_detail_name),
                'is_ext_speaker' => $isExtSpeaker,
                'updated_by' => $updatedBy,
            ];

            if ($request->hasFile('training_poster')) {
                $this->gcsDelete($schedule->training_poster);

                $scheduleUpdate['training_poster'] = $this->gcsUpload($request->file('training_poster'), self::POSTER_FOLDER);
            }

            $schedule->update($scheduleUpdate);

            $deadline = $request->filled('registration_deadline')
                ? $request->registration_deadline
                : max(Carbon::parse($request->schedule_date)->subDays(3), Carbon::today())->toDateString();

            $isOffsite = in_array($request->mode, ['OFFLINE', 'HYBRID'], true);

            if ($isExtSpeaker) {
                $speakerUsername = null;
                $speakerName = null;
                $extSpeakerName = $this->combineExtSpeakers($request->input('ext_speaker_name', [])) ?: null;
            } else {
                [$speakerUsername, $speakerName] = $this->combineSpeakers($request->input('speaker_username', []), $request->input('speaker_name', []));
                $speakerUsername = $speakerUsername ?: null;
                $speakerName = $speakerName ?: null;
                $extSpeakerName = null;
            }

            $detail->update([
                'schedule_date' => $request->schedule_date,
                'schedule_start_time' => $request->start_time,
                'schedule_end_time' => $request->end_time,
                'places_id' => $isOffsite ? $request->places_id : null,
                'training_mode' => $request->mode,
                'training_platform' => $request->platform,
                'training_meeting_link' => $request->meeting_link,
                'registration_deadline' => $deadline,
                'training_speaker_username' => $speakerUsername,
                'training_speaker_name' => $speakerName,
                'training_ext_speaker_name' => $extSpeakerName,
                'published_datetime' => $request->published_datetime ?: null,
                'updated_by' => $updatedBy,
            ]);

            $detail->quota()->delete();
            $this->syncQuota($detail, $request->input('quota', []), $schedule->training_id, $schedule->training_detail_id, $updatedBy);

            DB::connection('pgsql5')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Schedule berhasil diupdate',
            ]);
        } catch (\Throwable $e) {
            DB::connection('pgsql5')->rollBack();

            \Illuminate\Support\Facades\Log::error('Training schedule update failed', [
                'schedule_id' => $id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal update schedule',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Move the date/time of a schedule that's already PUBLISHED or CLOSED —
     * unlike updateSchedule() this doesn't touch level/batch/quota, cascades
     * schedule_date onto every still-active registration (it's denormalized
     * on tr_lnd_training_registration), and notifies those registrants so a
     * silently-kept seat can't strand someone who can't make the new date.
     */
    public function reschedule(Request $request, $id)
    {
        $detail = MsLndTrainingSchedule::findOrFail($id);
        $currentLabel = self::STATUS_LABEL_MAP[$detail->status] ?? $detail->status;

        if (!in_array($currentLabel, ['PUBLISHED', 'CLOSED'], true)) {
            $message = $currentLabel === 'DRAFT'
                ? 'Schedule berstatus DRAFT belum perlu di-reschedule — gunakan Edit'
                : "Schedule berstatus {$currentLabel} tidak dapat di-reschedule";

            return response()->json(['success' => false, 'message' => $message], 422);
        }

        $request->validate([
            'schedule_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'registration_deadline' => 'nullable|date|after_or_equal:today|before_or_equal:schedule_date',
            'reason' => 'required|string|max:500',
        ]);

        $oldDate = $detail->schedule_date?->toDateString();
        $newDate = $request->schedule_date;

        DB::connection('pgsql5')->beginTransaction();

        try {
            $user = Auth::user();
            $updatedBy = $user->username ?? 'system';

            // Moving the date earlier can strand the old deadline past the
            // new one (e.g. a deadline set for the old date now falls after
            // it) — re-derive it with the same "3 days before, floor today"
            // default used on create/edit whenever that would happen.
            $newScheduleDate = Carbon::parse($newDate);
            $existingDeadline = $detail->registration_deadline ? Carbon::parse($detail->registration_deadline) : null;

            if ($request->filled('registration_deadline')) {
                $deadline = $request->registration_deadline;
            } elseif ($existingDeadline && $existingDeadline->lessThanOrEqualTo($newScheduleDate)) {
                $deadline = $existingDeadline->toDateString();
            } else {
                $deadline = max($newScheduleDate->copy()->subDays(3), Carbon::today())->toDateString();
            }

            $detail->update([
                'schedule_date' => $newDate,
                'schedule_start_time' => $request->start_time,
                'schedule_end_time' => $request->end_time,
                'registration_deadline' => $deadline,
                // Moving a CLOSED schedule's date only makes sense if the
                // intent is to accept registrations again — the validated
                // schedule_date is already required to be >= today.
                'status' => $currentLabel === 'CLOSED' ? self::STATUS_CODE_MAP['PUBLISHED'] : $detail->status,
                'updated_by' => $updatedBy,
            ]);

            // Same "active registration" filter used by register()'s duplicate
            // check: seated (null), waitlisted ('W') or offered ('O') — never
            // cancelled, never a rejected approval.
            $registrations = TrLndTrainingRegistration::where('schedule_id', $detail->schedule_id)
                ->where(function ($q) {
                    $q->whereNull('status_registration')
                        ->orWhere('status_registration', '!=', TrLndTrainingRegistration::REG_STATUS_CANCELLED);
                })
                ->where('status', '!=', TrLndTrainingRegistration::STATUS_REJECTED)
                ->get();

            foreach ($registrations as $registration) {
                $registration->schedule_date = $newDate;
                $registration->updated_by = $updatedBy;
                $registration->save();
            }

            DB::connection('pgsql5')->commit();
        } catch (\Throwable $e) {
            DB::connection('pgsql5')->rollBack();

            \Illuminate\Support\Facades\Log::error('Training reschedule failed', [
                'schedule_id' => $id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal reschedule',
                'error' => $e->getMessage(),
            ], 500);
        }

        // The schedule change is already committed, so one failed notice (e.g.
        // the SMTP relay's "421 Too many messages" rate limit) must not abort
        // the loop and leave everyone after it un-notified. The in-app
        // message is written before the email is attempted, so a mail
        // failure still leaves the in-app notice in place.
        $timeLabel = substr($request->start_time, 0, 5).'-'.substr($request->end_time, 0, 5);
        $failed = [];

        foreach ($registrations as $registration) {
            try {
                TrainingWaitlistNotifier::notifyReschedule($registration->fresh(['schedule.schedule.training']), $oldDate, $newDate, $timeLabel);
            } catch (\Throwable $e) {
                $failed[] = $registration->training_regist_id;

                \Illuminate\Support\Facades\Log::error('Training reschedule notification failed', [
                    'schedule_id' => $detail->schedule_id,
                    'training_regist_id' => $registration->training_regist_id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $message = count($registrations) > 0
            ? 'Schedule berhasil di-reschedule, '.(count($registrations) - count($failed)).' dari '.count($registrations).' peserta telah diberi notifikasi. Email dikirim bertahap (15 per 5 menit)'
            : 'Schedule berhasil di-reschedule';

        if ($failed) {
            $message .= '. '.count($failed).' notifikasi gagal dibuat (lihat log)';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'failed_notifications' => $failed,
        ]);
    }

    /**
     * Seats currently held per schedule and quota pool (registration_cpny_id):
     * pending/approved (null) or offered ('O'), never rejected — the same
     * definition TrainingRegistrationController::activeSeatCount() enforces
     * as the hard cap, so a quota can't be lowered under what that cap counts.
     *
     * @return array<string, array<string, int>> [schedule_id => [cpny_id => seats]]
     */
    private function seatsUsedBySchedule(array $scheduleIds): array
    {
        if (!$scheduleIds) {
            return [];
        }

        $used = [];

        TrLndTrainingRegistration::whereIn('schedule_id', $scheduleIds)
            ->usesSeat()
            ->where(function ($q) {
                $q->whereNull('status_registration')
                    ->orWhere('status_registration', TrLndTrainingRegistration::REG_STATUS_OFFERED);
            })
            ->where('status', '!=', TrLndTrainingRegistration::STATUS_REJECTED)
            ->selectRaw('schedule_id, registration_cpny_id, count(*) as seats')
            ->groupBy('schedule_id', 'registration_cpny_id')
            ->get()
            ->each(function ($r) use (&$used) {
                $used[$r->schedule_id][$r->registration_cpny_id] = (int) $r->seats;
            });

        return $used;
    }

    /**
     * Registrations of ANY status per schedule and quota pool. A company with
     * even one (e.g. rejected) can't have its quota row removed.
     *
     * @return array<string, array<string, int>> [schedule_id => [cpny_id => count]]
     */
    private function appliedBySchedule(array $scheduleIds): array
    {
        if (!$scheduleIds) {
            return [];
        }

        $applied = [];

        TrLndTrainingRegistration::whereIn('schedule_id', $scheduleIds)
            ->selectRaw('schedule_id, registration_cpny_id, count(*) as total')
            ->groupBy('schedule_id', 'registration_cpny_id')
            ->get()
            ->each(function ($r) use (&$applied) {
                $applied[$r->schedule_id][$r->registration_cpny_id] = (int) $r->total;
            });

        return $applied;
    }

    /**
     * Change the quota pax of a PUBLISHED/CLOSED schedule. Only existing
     * company rows can be adjusted, and no row may drop below the seats it
     * already holds. The registration flow takes a row lock on these quota
     * rows, so locking them here too serializes against an in-flight register.
     */
    public function updateQuota(Request $request, $id)
    {
        $detail = MsLndTrainingSchedule::findOrFail($id);
        $currentLabel = self::STATUS_LABEL_MAP[$detail->status] ?? $detail->status;

        if (!in_array($currentLabel, ['PUBLISHED', 'CLOSED'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Quota schedule berstatus {$currentLabel} diubah lewat Edit (hanya PUBLISHED/CLOSED yang memakai Edit Quota)",
            ], 422);
        }

        $request->validate([
            'quota' => 'required|array|min:1',
            'quota.*.cpny_id' => ['required', 'string', 'max:10', $this->quotaCompanyRule()],
            'quota.*.quota_pax' => 'required|integer|min:1',
        ]);

        $submitted = collect($request->input('quota'))->map(fn ($r) => trim($r['cpny_id']));

        if ($submitted->count() !== $submitted->unique()->count()) {
            return response()->json(['success' => false, 'message' => 'Company tidak boleh duplikat'], 422);
        }

        DB::connection('pgsql5')->beginTransaction();

        try {
            $updatedBy = Auth::user()->username ?? 'system';

            $quotas = MsLndTrainingQuota::where('schedule_id', $detail->schedule_id)
                ->lockForUpdate()
                ->get()
                ->keyBy('cpny_id');

            $used = $this->seatsUsedBySchedule([$detail->schedule_id])[$detail->schedule_id] ?? [];
            $errors = [];

            foreach ($request->input('quota') as $row) {
                $cpnyId = trim($row['cpny_id']);

                if ((int) $row['quota_pax'] < ($used[$cpnyId] ?? 0)) {
                    $errors[] = "Quota {$cpnyId} tidak boleh kurang dari {$used[$cpnyId]} (seat yang sudah terpakai)";
                }
            }

            // Companies dropped from the list are removed — but only when they
            // hold no seats, otherwise those registrations would be orphaned.
            $removed = $quotas->keys()->diff($submitted);

            $applied = $this->appliedBySchedule([$detail->schedule_id])[$detail->schedule_id] ?? [];

            foreach ($removed as $cpnyId) {
                if (($applied[$cpnyId] ?? 0) > 0) {
                    $errors[] = "Company {$cpnyId} tidak bisa dihapus, sudah ada {$applied[$cpnyId]} pendaftar";
                }
            }

            if ($errors) {
                DB::connection('pgsql5')->rollBack();

                return response()->json(['success' => false, 'message' => implode("\n", $errors)], 422);
            }

            $header = MsLndTrainingDetail::where('training_detail_id', $detail->training_detail_id)->firstOrFail();

            foreach ($request->input('quota') as $row) {
                $cpnyId = trim($row['cpny_id']);

                if (isset($quotas[$cpnyId])) {
                    $quotas[$cpnyId]->update([
                        'quota_pax' => (int) $row['quota_pax'],
                        'updated_by' => $updatedBy,
                    ]);
                } else {
                    $this->syncQuota($detail, [$row], $header->training_id, $header->training_detail_id, $updatedBy);
                }
            }

            if ($removed->isNotEmpty()) {
                MsLndTrainingQuota::where('schedule_id', $detail->schedule_id)
                    ->whereIn('cpny_id', $removed->all())
                    ->delete();
            }

            DB::connection('pgsql5')->commit();

            return response()->json(['success' => true, 'message' => 'Quota berhasil diupdate']);
        } catch (\Throwable $e) {
            DB::connection('pgsql5')->rollBack();

            \Illuminate\Support\Facades\Log::error('Training quota update failed', [
                'schedule_id' => $id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal update quota',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function syncQuota(
        MsLndTrainingSchedule $detail,
        array $quotaRows,
        string $trainingId,
        string $trainingDetailId,
        string $username
    ): void {
        foreach ($quotaRows as $row) {
            if (empty($row['cpny_id'])) {
                continue;
            }

            MsLndTrainingQuota::create([
                'schedule_id' => $detail->schedule_id,
                'training_id' => $trainingId,
                'training_detail_id' => $trainingDetailId,
                'cpny_id' => trim($row['cpny_id']),
                'quota_pax' => (int) $row['quota_pax'],
                'status' => 'A',
                'created_by' => $username,
            ]);
        }
    }

    public function scheduleStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:DRAFT,PUBLISHED,CLOSED,CANCELLED',
        ]);

        $detail = MsLndTrainingSchedule::findOrFail($id);

        $currentLabel = self::STATUS_LABEL_MAP[$detail->status] ?? $detail->status;
        $allowed = self::ALLOWED_STATUS_TRANSITIONS[$currentLabel] ?? [];

        if (!in_array($request->status, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => "Tidak bisa mengubah status dari {$currentLabel} ke {$request->status}",
            ], 422);
        }

        $user = Auth::user();
        $attributes = [
            'status' => self::STATUS_CODE_MAP[$request->status],
            'updated_by' => $user->username ?? 'system',
        ];

        if ($currentLabel === 'CLOSED') {
            // Reopen: only before the event starts (same start boundary as
            // the attendance window — date + start time, start of day if unset).
            $date = $detail->schedule_date;
            $start = $date
                ? ($detail->schedule_start_time
                    ? Carbon::parse($date->format('Y-m-d').' '.$detail->schedule_start_time)
                    : $date->copy()->startOfDay())
                : null;

            if (!$start || !now()->lessThan($start)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Registration tidak bisa dibuka kembali karena training sudah dimulai',
                ], 422);
            }

            // A lapsed deadline would keep blocking registrations even though
            // the status is open again, so extend it to the event date.
            if ($detail->registration_deadline && Carbon::parse($detail->registration_deadline)->endOfDay()->isPast()) {
                $attributes['registration_deadline'] = $date->format('Y-m-d');
            }
        }

        $detail->update($attributes);

        return response()->json([
            'success' => true,
            'status' => $request->status,
            'message' => 'Status schedule berhasil diupdate',
        ]);
    }

    /**
     * Level options for the schedule "Level" picker: distinct group_job_level
     * labels from hr_ms_sto_subgrading_joblevel, scoped to the caller's
     * company group. The label itself is what gets stored on
     * ms_lnd_training_detail.job_level — there's no separate id to key on.
     */
    public function levelSearch(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $query = StoSubGradingJobLevel::query()
            ->where('status', 'A')
            ->where('group_cpny_id', $this->userGroupCpnyId())
            ->whereNotNull('group_job_level');

        if ($search !== '') {
            $query->where('group_job_level', 'ilike', "%{$search}%");
        }

        $levels = $query->distinct()->orderBy('group_job_level')->limit(50)->pluck('group_job_level');

        return response()->json([
            'results' => $levels->map(fn ($level) => [
                'id' => $level,
                'text' => $level,
            ]),
        ]);
    }

    public function speakerSearch(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $query = User::query()->where('group_cpny_id', $this->userGroupCpnyId());

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('username', 'ilike', "%{$search}%");
            });
        }

        $rows = $query->orderBy('name')->limit(50)->get(['username', 'name']);

        return response()->json([
            'results' => $rows->map(fn ($row) => [
                'id' => $row->username,
                'text' => $row->name ?: $row->username,
            ]),
        ]);
    }

    public function companySearch(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $query = MsCompany::query()
            ->where('status', 'A')
            ->where('group_cpny_id', $this->userGroupCpnyId());

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('cpny_id', 'ilike', "%{$search}%")
                    ->orWhere('cpny_name', 'ilike', "%{$search}%");
            });
        }

        $rows = $query->orderBy('cpny_name')->limit(50)->get();

        return response()->json([
            'results' => $rows->map(fn ($row) => [
                'id' => $row->cpny_id,
                'text' => $row->cpny_name,
            ]),
        ]);
    }

    public function placeSearch(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $query = MsLndPlaces::query()->where('status', 'A');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('places_id', 'ilike', "%{$search}%")
                    ->orWhere('places_name', 'ilike', "%{$search}%");
            });
        }

        $rows = $query->orderBy('places_name')->limit(50)->get();

        return response()->json([
            'results' => $rows->map(fn ($row) => [
                'id' => $row->places_id,
                'text' => $row->places_name,
            ]),
        ]);
    }
}
