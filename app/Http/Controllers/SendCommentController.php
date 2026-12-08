<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SysUserRole;
use App\Models\TrApproval;
use App\Models\TrAttachment;
use App\Models\TrMessage;
use App\Models\TrProjectMessage;
use App\Models\TrProjectTask;
use App\Models\User;
use App\Services\DocumentNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SendCommentController extends Controller
{
    // Doctypes where GAACCESS users (not just COSTCTRLACCESS) can use private notes,
    // scoped to documents they're actually on the approval line for.
    private const GA_NOTE_DOCTYPES = ['VCR', 'BCR'];

    private function hasCostCtrlAccess(string $username): bool
    {
        return SysUserRole::where('username', $username)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();
    }

    // Whether this user has private-note capability for this doctype at all
    // (regardless of which specific document), used to gate the UI/endpoints.
    private function canUsePrivateNotesForDoctype(?User $user, string $doctype): bool
    {
        $username = $user->username ?? ($user->email ?? null);
        if (!$username) {
            return false;
        }

        return $this->hasCostCtrlAccess($username)
            || (in_array($doctype, self::GA_NOTE_DOCTYPES, true) && $user->hasRole('GAACCESS'));
    }

    // Whether this user can see/post private notes on this specific document.
    // COSTCTRLACCESS: any document. GAACCESS: only VCR/BCR docs they're on the approval line for.
    private function hasPrivateNoteAccess(?User $user, string $doctype, $refnbr): bool
    {
        $username = $user->username ?? ($user->email ?? null);
        if (!$username) {
            return false;
        }

        if ($this->hasCostCtrlAccess($username)) {
            return true;
        }

        if (in_array($doctype, self::GA_NOTE_DOCTYPES, true) && $user->hasRole('GAACCESS')) {
            return DocumentNotificationService::isOnApprovalLine($doctype, $refnbr, $username);
        }

        return false;
    }

    // Subset of $refnbrs this user may see private-note counts for.
    private function privateNoteAllowedRefnbrs(?User $user, string $doctype, array $refnbrs): Collection
    {
        $username = $user->username ?? ($user->email ?? null);
        if (!$username || empty($refnbrs)) {
            return collect();
        }

        if ($this->hasCostCtrlAccess($username)) {
            return collect($refnbrs);
        }

        if (in_array($doctype, self::GA_NOTE_DOCTYPES, true) && $user->hasRole('GAACCESS')) {
            return DocumentNotificationService::approvalLineRefnbrs($doctype, $refnbrs, $username);
        }

        return collect();
    }

    // Generic @mention-audience resolver for the "creator + approval line (+ optional PIC)"
    // modules (SPPB/SPPJ/SPPK/SPPT, IMBudget, CS, WO, BAST, Item Request). Ticket/ACR/ITR keep
    // their own dedicated mentionableUsers() endpoints and are not served by this route.
    public function mentionableUsers(string $doctype, $id)
    {
        $config = DocumentNotificationService::extendedDocTypeConfig()[$doctype] ?? null;

        abort_if(!$config, 404);

        $doc = $config['model']::where($config['idCol'], $id)->firstOrFail();

        $creatorUsernames = collect($config['creatorFields'])->map(fn ($f) => $doc->{$f} ?? null);

        $approvalUsernames = !empty($config['approvalDoctype'])
            ? DocumentNotificationService::splitApproverUsernames(
                TrApproval::where('refnbr', $id)
                    ->where('aprv_doctype', $config['approvalDoctype'])
                    ->pluck('aprv_username')
            )
            : collect();

        $picUsernames = isset($config['picField']) ? collect([$doc->{$config['picField']} ?? null]) : collect();

        $roleUsernames = !empty($config['roleIds'])
            ? DocumentNotificationService::resolveRoleUsernamesForCompany($config['roleIds'], $doc->{$config['companyCol'] ?? 'cpny_id'} ?? null)
            : collect();

        $usernames = $creatorUsernames->merge($approvalUsernames)->merge($picUsernames)->merge($roleUsernames)
            ->filter()
            ->map(fn ($u) => strtolower(trim($u)))
            ->unique()
            ->reject(fn ($u) => $u === strtolower(Auth::user()->username));

        $users = User::query()
            ->whereIn(DB::raw('lower(username)'), $usernames->all())
            ->get(['username', 'name'])
            ->values();

        return response()->json($users);
    }

    public function sendmsg(int $id, string $doctype, Request $request)
    {
        // $user = $request->user();   // ambil user yg login
        $user = Auth::user();
        $username = $user ? $user->username : 'system';


        TrMessage::create([
            'refnbr'        => $request->doc_no ?? $request->docid ?? (string)$id,          // menyesuaikan dengan nama field baru
            'doctype'       => $doctype,
            'message_date'  => Carbon::now(),
            'username'      => $user->username,
            'name'          => $user->name,
            'message'       => $request->reason,
            'status'        => 'A',
            'created_by'    => $user->username,
            'updated_by'    => $user->username,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message successfully saved!'
        ]);
    }

    /**
     * Simpan pesan dengan company scope untuk dokumen yang nomor referensinya
     * dapat sama antar-company.
     */
    public function sendmsgWithCpnyid(
        int $id,
        string $doctype,
        string $cpnyId,
        Request $request,
        ?string $messageType = null
    ) {
        $user = Auth::user();
        $username = $user->username ?? 'system';

        $comment = TrMessage::create([
            'refnbr' => $request->doc_no ?? $request->docid ?? (string) $id,
            'message_type' => $messageType,
            'doctype' => $doctype,
            'message_date' => Carbon::now(),
            'cpny_id' => strtoupper(trim($cpnyId)),
            'username' => $username,
            'name' => $user->name ?? $username,
            'message' => $request->reason,
            'status' => 'A',
            'created_by' => $username,
            'updated_by' => $username,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message successfully saved!',
            'comment' => $comment,
        ]);
    }

    public function fetchComments(string $doctype, $id)
    {
        TrProjectTask::abortUnlessAccessible($doctype, $id);

        $comments = TrProjectMessage::modelFor($doctype)::where('doctype', $doctype)
            ->where('refnbr', $id)
            ->where('status', 'A')
            ->where(function ($q) {
                $q->whereNull('message_type')
                    ->orWhere('message_type', '!=', 'Private');
            })
            ->orderByDesc('message_date')
            ->get();

        // Project module chats: who has read up to each message.
        $seen = \App\Services\PmChatUnread::seenBy($doctype, (string) $id, $comments);
        foreach ($comments as $c) {
            $c->setAttribute('seen_by', $seen[$c->id] ?? []);
        }

        return response()->json([
            'status'   => 'success',
            'comments' => $comments,
        ]);
    }

    // POST /comments/{doctype}/{id}
    public function storeComment(Request $request, string $doctype, $id)
    {
        $request->validate([
            // Project chat lives in a TEXT column; other modules' tr_message keeps the old cap.
            'comment'          => 'required_without:attachment_ids|nullable|string|max:'
                . (in_array(strtoupper($doctype), TrProjectMessage::DOCTYPES, true) ? 20000 : 500),
            'attachment_ids'   => 'nullable|array|max:10',
            'attachment_ids.*' => 'integer',
        ]);

        TrProjectTask::abortUnlessAccessible($doctype, $id);

        $user = $request->user();

        // Files shared in chat: already uploaded to this same doc's attachments
        // (so they're in its Files tab); only accept ids that belong to it.
        $message = trim((string) $request->comment);
        if ($ids = $request->input('attachment_ids')) {
            $markers = TrAttachment::whereIn('id', $ids)
                ->where('doctype', strtoupper($doctype))
                ->where('refnbr', (string) $id)
                ->where('status', 'A')
                ->orderBy('id')
                ->get()
                ->map(fn ($att) => TrMessage::fileMarker($att))
                ->implode("\n");
            $message = trim($message . "\n" . $markers);
        }

        if ($message === '') {
            return response()->json(['status' => 'error', 'message' => 'Message is empty.'], 422);
        }

        $comment = TrProjectMessage::modelFor($doctype)::create([
            'refnbr'        => $id,
            'doctype'       => $doctype,
            'message_date'  => Carbon::now(),
            'message_type'  => 'Public',
            'username'      => $user->username ?? ($user->email ?? 'system'),
            'name'          => $user->name ?? $user->username ?? 'System',
            'message'       => $message,
            'status'        => 'A',
            'created_by'    => $user->username ?? ($user->email ?? 'system'),
            'updated_by'    => $user->username ?? ($user->email ?? 'system'),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Comment added successfully!',
            'comment' => $comment,
        ]);
    }

    // Minutes a sender can still edit or unsend a Project-chat message.
    private const MESSAGE_EDIT_WINDOW = 5;

    // The viewer's own, still-active message in this thread — or an error
    // response when it isn't theirs, is gone, or is past the 5-minute window.
    private function ownEditableMessage(Request $request, string $doctype, $id, int $messageId)
    {
        abort_unless(in_array(strtoupper($doctype), TrProjectMessage::DOCTYPES, true), 404);
        TrProjectTask::abortUnlessAccessible($doctype, $id);

        $user = $request->user();
        $username = $user->username ?? ($user->email ?? 'system');

        $message = TrProjectMessage::where('id', $messageId)
            ->where('doctype', $doctype)
            ->where('refnbr', $id)
            ->where('status', 'A')
            ->first();

        if (!$message || strcasecmp(trim((string) $message->username), trim($username)) !== 0) {
            return response()->json(['status' => 'error', 'message' => 'You can only change your own messages.'], 403);
        }

        if (Carbon::parse($message->message_date)->addMinutes(self::MESSAGE_EDIT_WINDOW)->isPast()) {
            return response()->json(['status' => 'error', 'message' => 'Messages can only be edited or unsent within ' . self::MESSAGE_EDIT_WINDOW . ' minutes of sending.'], 403);
        }

        return [$message, $username];
    }

    // PUT /comments/{doctype}/{id}/{messageId} — text only; shared files stay.
    public function updateComment(Request $request, string $doctype, $id, int $messageId)
    {
        $request->validate(['comment' => 'nullable|string|max:20000']);

        $found = $this->ownEditableMessage($request, $doctype, $id, $messageId);
        if (!is_array($found)) {
            return $found;
        }
        [$message, $username] = $found;

        preg_match_all(TrMessage::FILE_MARKER_PATTERN, (string) $message->message, $files);
        $text = trim((string) $request->comment);
        $body = trim($text . "\n" . implode("\n", $files[0]));

        if ($body === '') {
            return response()->json(['status' => 'error', 'message' => 'Message is empty — unsend it instead.'], 422);
        }

        $message->forceFill(['message' => $body, 'updated_by' => $username, 'updated_at' => Carbon::now()])->save();

        return response()->json(['status' => 'success', 'comment' => $message]);
    }

    // DELETE /comments/{doctype}/{id}/{messageId} — unsend (soft delete).
    public function destroyComment(Request $request, string $doctype, $id, int $messageId)
    {
        $found = $this->ownEditableMessage($request, $doctype, $id, $messageId);
        if (!is_array($found)) {
            return $found;
        }
        [$message, $username] = $found;

        $message->forceFill(['status' => 'D', 'deleted_by' => $username, 'deleted_at' => Carbon::now()])->save();

        return response()->json(['status' => 'success']);
    }

    // GET /private-notes/{doctype}/{id}
    public function fetchPrivateNotes(string $doctype, $id)
    {
        TrProjectTask::abortUnlessAccessible($doctype, $id);

        $user = Auth::user();
        $username = $user->username ?? ($user->email ?? null);

        if (!$this->hasPrivateNoteAccess($user, $doctype, $id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You do not have access to private notes.',
            ], 403);
        }

        $notes = TrProjectMessage::modelFor($doctype)::where('doctype', $doctype)
            ->where('refnbr', $id)
            ->where('message_type', 'Private')
            ->where('username', $username)
            ->orderByDesc('message_date')
            ->get();

        return response()->json([
            'status' => 'success',
            'notes'  => $notes,
        ]);
    }

    // GET /private-notes-counts/{doctype}
    public function countPrivateNotes(Request $request, string $doctype)
    {
        $user = Auth::user();
        $username = $user->username ?? ($user->email ?? null);

        if (!$this->canUsePrivateNotesForDoctype($user, $doctype)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You do not have access to private notes.',
            ], 403);
        }

        $refnbrs = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('refnbrs', '')))));

        if (empty($refnbrs)) {
            return response()->json([
                'status' => 'success',
                'counts' => (object) [],
            ]);
        }

        // GAACCESS users only get counts for refnbrs they're actually on the approval line for.
        $allowedRefnbrs = $this->privateNoteAllowedRefnbrs($user, $doctype, $refnbrs);

        if ($allowedRefnbrs->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'counts' => (object) [],
            ]);
        }

        $counts = TrProjectMessage::modelFor($doctype)::where('doctype', $doctype)
            ->where('message_type', 'Private')
            ->where('username', $username)
            ->whereIn('refnbr', $allowedRefnbrs)
            ->selectRaw('refnbr, count(*) as total')
            ->groupBy('refnbr')
            ->pluck('total', 'refnbr');

        return response()->json([
            'status' => 'success',
            'counts' => $counts,
        ]);
    }

    // POST /private-notes/{doctype}/{id}
    public function storePrivateNote(Request $request, string $doctype, $id)
    {
        $request->validate([
            'note' => 'required|string|max:500',
        ]);

        TrProjectTask::abortUnlessAccessible($doctype, $id);

        $user = $request->user();
        $username = $user->username ?? ($user->email ?? null);

        if (!$this->hasPrivateNoteAccess($user, $doctype, $id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You do not have access to private notes.',
            ], 403);
        }

        $note = TrProjectMessage::modelFor($doctype)::create([
            'refnbr'        => $id,
            'doctype'       => $doctype,
            'message_date'  => Carbon::now(),
            'message_type'  => 'Private',
            'username'      => $username,
            'name'          => $user->name ?? $username,
            'message'       => $request->note,
            'status'        => 'A',
            'created_by'    => $username,
            'updated_by'    => $username,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Private note added successfully!',
            'note'    => $note,
        ]);
    }
}
