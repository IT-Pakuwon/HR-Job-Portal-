<?php

namespace App\Services;

use App\Mail\TicketAssignedMail;
use App\Mail\TicketCancelledMail;
use App\Mail\TicketCompletedMail;
use App\Mail\TicketCreatedMail;
use App\Mail\TicketReopenMail;
use App\Mail\TicketTransferMail;
use App\Models\MsTicketCategoryDept;
use App\Models\MsWaSetting;
use App\Models\SysUserRole;
use App\Models\TrTicket;
use App\Models\TrTicketActivity;
use App\Models\User;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TicketNotificationService
{
    // Ticket types that support a per-company override with a shared
    // 'ALL' fallback row when no company-specific chat group is set.
    protected const ALL_COMPANY_FALLBACK_TICKET_TYPES = [
        'BSSUPPORTTICKET',
        'FOSUPPORTTICKET',
        'ENGSUPPORTTICKET',
        'BA_BS',
        'BA_ENG',
        'BA_FO',
    ];

    // BS/FO ticket types only get a WhatsApp notification on ticket
    // creation; Engineering gets notified on a wider (but still limited)
    // set of events — see ENG_ALLOWED_WHATSAPP_EVENTS below.
    protected const CREATED_ONLY_WHATSAPP_TICKET_TYPES = [
        'BSSUPPORTTICKET',
        'FOSUPPORTTICKET',
        'BA_BS',
        'BA_FO',
    ];

    protected const ENG_WHATSAPP_TICKET_TYPES = [
        'ENGSUPPORTTICKET',
        'BA_ENG',
    ];

    // Engineering tickets skip WhatsApp for PROCESS, PENDING and REJECTED —
    // only these events are worth pinging the group chat for.
    protected const ENG_ALLOWED_WHATSAPP_EVENTS = [
        'CREATED',
        'RESPONSE',
        'PENDING APPROVAL',
        'COMPLETED',
        'REVISE',
        'OPEN',
    ];

    protected function getCompanyChatId(
        string $cpnyId,
        string $ticketType
    ): ?string {
        $chatId = MsWaSetting::query()

            ->where('cpny_id', $cpnyId)

            ->where('ticket_type', $ticketType)

            ->where('status', 'A')

            ->value('chat_id');

        if ($chatId) {
            return $chatId;
        }

        if (!in_array($ticketType, self::ALL_COMPANY_FALLBACK_TICKET_TYPES, true)) {
            return null;
        }

        return MsWaSetting::query()

            ->where('cpny_id', 'ALL')

            ->where('ticket_type', $ticketType)

            ->where('status', 'A')

            ->value('chat_id');
    }

    protected function getUserEmail(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        return $user->notification_email
            ?: $user->email;
    }

    protected function ticketDoctypeFor(TrTicket $ticket): string
    {
        return in_array($ticket->ticket_type, ['ENGSUPPORTTICKET', 'BSSUPPORTTICKET', 'FOSUPPORTTICKET', 'BA_BS', 'BA_ENG', 'BA_FO'], true)
            ? 'TOK'
            : 'TIC';
    }

    protected function getITUsers()
    {
        $usernames = SysUserRole::query()

            ->whereIn('role_id', [
                'ITHARDWARE',
                'ITSOFTWARE',
            ])

            ->pluck('username')

            ->unique()

            ->values();

        return User::query()

            ->whereIn(
                'username',
                $usernames
            )

            ->where('status', 'A')

            ->get();
    }

    public function ticketCreated(
        TrTicket $ticket
    ) {
        $emails = collect();

        $picUsernames = MsTicketCategoryDept::query()

            ->where('ticket_categoryid', $ticket->ticket_categoryid)

            ->where('status', 'A')

            ->pluck('username')

            ->unique()

            ->values();

        $picUsers = User::query()

            ->whereIn('username', $picUsernames)

            ->where('status', 'A')

            ->get();

        foreach ($picUsers as $user) {
            $email =
                $this->getUserEmail($user);

            if ($email) {
                $emails->push($email);
            }
        }

        $requester = User::query()

            ->where(
                'username',
                $ticket->user_peminta
            )

            ->first();

        $requesterEmail =
            $this->getUserEmail(
                $requester
            );

        if ($requesterEmail) {
            $emails->push(
                $requesterEmail
            );
        }

        $emails = $emails

            ->filter()

            ->unique()

            ->values();

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(
                    new TicketCreatedMail(
                        $ticket
                    )
                );
            } catch (\Throwable $e) {
                Log::error(
                    'Ticket Created Mail Failed',
                    [
                        'ticketid' => $ticket->ticketid,

                        'email' => $email,

                        'error' => $e->getMessage(),
                    ]
                );
            }
        }
    }

    public function ticketAssigned(
        TrTicket $ticket
    ) {
        if (!$ticket->pic_ticket) {
            return;
        }

        $pic = User::query()

            ->where(
                'username',
                $ticket->pic_ticket
            )

            ->first();

        $email =
            $this->getUserEmail(
                $pic
            );

        if (!$email) {
            return;
        }

        try {
            Mail::to($email)->send(
                new TicketAssignedMail(
                    $ticket
                )
            );
        } catch (\Throwable $e) {
            Log::error(
                'Ticket Assigned Mail Failed',
                [
                    'ticketid' => $ticket->ticketid,

                    'email' => $email,

                    'error' => $e->getMessage(),
                ]
            );
        }
    }

    public function ticketCompleted(
        TrTicket $ticket
    ) {
        $requester = User::query()

            ->where(
                'username',
                $ticket->user_peminta
            )

            ->first();

        $email =
            $this->getUserEmail(
                $requester
            );

        if (!$email) {
            return;
        }

        try {
            Mail::to($email)->send(
                new TicketCompletedMail(
                    $ticket
                )
            );
        } catch (\Throwable $e) {
            Log::error(
                'Ticket Completed Mail Failed',
                [
                    'ticketid' => $ticket->ticketid,

                    'email' => $email,

                    'error' => $e->getMessage(),
                ]
            );
        }
    }

    public function ticketReopened(
        TrTicket $ticket
    ) {
        $emails = collect();

        $requester = User::query()

            ->where(
                'username',
                $ticket->user_peminta
            )

            ->first();

        $requesterEmail =
            $this->getUserEmail(
                $requester
            );

        if ($requesterEmail) {
            $emails->push(
                $requesterEmail
            );
        }

        if ($ticket->pic_ticket) {
            $pic = User::query()

                ->where(
                    'username',
                    $ticket->pic_ticket
                )

                ->first();

            $picEmail =
                $this->getUserEmail(
                    $pic
                );

            if ($picEmail) {
                $emails->push(
                    $picEmail
                );
            }
        }

        $emails = $emails

            ->filter()

            ->unique()

            ->values();

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(
                    new TicketReopenMail(
                        $ticket
                    )
                );
            } catch (\Throwable $e) {
                Log::error(
                    'Ticket Reopen Mail Failed',
                    [
                        'ticketid' => $ticket->ticketid,

                        'email' => $email,

                        'error' => $e->getMessage(),
                    ]
                );
            }
        }
    }

    public function ticketTransferred(
        TrTicket $ticket
    ) {
        if (!$ticket->pic_ticket) {
            return;
        }

        $pic = User::query()

            ->where(
                'username',
                $ticket->pic_ticket
            )

            ->first();

        $email =
            $this->getUserEmail(
                $pic
            );

        if (!$email) {
            return;
        }

        try {
            Mail::to($email)->send(
                new TicketTransferMail($ticket)
            );
        } catch (\Throwable $e) {
            Log::error(
                'Ticket Transfer Mail Failed',
                [
                    'ticketid' => $ticket->ticketid,

                    'email' => $email,

                    'error' => $e->getMessage(),
                ]
            );
        }
    }

    public function ticketCancelled(
        TrTicket $ticket
    ) {
        $requester = User::query()

            ->where(
                'username',
                $ticket->user_peminta
            )

            ->first();

        $email =
            $this->getUserEmail(
                $requester
            );

        if (!$email) {
            return;
        }

        try {
            Mail::to($email)->send(
                new TicketCancelledMail(
                    $ticket
                )
            );
        } catch (\Throwable $e) {
            Log::error(
                'Ticket Cancelled Mail Failed',
                [
                    'ticketid' => $ticket->ticketid,

                    'email' => $email,

                    'error' => $e->getMessage(),
                ]
            );
        }
    }

    protected WhatsappService $whatsapp;

    public function __construct(
        WhatsappService $whatsapp
    ) {
        $this->whatsapp = $whatsapp;
    }

    public function ticketCommented(
        TrTicket $ticket,
        string $commenterUsername,
        string $message
    ): void {
        $emails = collect();

        $requester = User::query()
            ->where('username', $ticket->user_peminta)
            ->first();

        $requesterEmail = $this->getUserEmail($requester);
        if ($requesterEmail) {
            $emails->push($requesterEmail);
        }

        if ($ticket->pic_ticket) {
            $pic = User::query()
                ->where('username', $ticket->pic_ticket)
                ->first();

            $picEmail = $this->getUserEmail($pic);
            if ($picEmail) {
                $emails->push($picEmail);
            }
        }

        $commenter = User::query()
            ->where('username', $commenterUsername)
            ->first();

        $commenterEmail = $commenter
            ? $this->getUserEmail($commenter)
            : null;

        $commenterName = $commenter?->name ?? $commenterUsername;

        $emails = $emails
            ->filter()
            ->unique()
            ->reject(fn($email) => $email === $commenterEmail)
            ->values();

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(
                    new \App\Mail\CommentNotificationMail(
                        $this->ticketDoctypeFor($ticket),
                        $ticket->ticketid,
                        $commenterName,
                        $message,
                        'TICKET'
                    )
                );
            } catch (\Throwable $e) {
                Log::error('Ticket Comment Mail Failed', [
                    'ticketid' => $ticket->ticketid,
                    'email'    => $email,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }

    public function ticketEnvision(
        TrTicket $ticket,
        string $responseSummary,
        string $responseDescr
    ): void {
        $ticket->load([
            'location',
            'subLocation',
        ]);

        $activity = TrTicketActivity::query()
            ->where('ticketid', $ticket->ticketid)
            ->where('status_pekerjaan', 'ENVISION')
            ->latest('id')
            ->first();

        Log::info('WA ENVISION ACTIVITY', [
            'ticketid' => $ticket->ticketid,
            'activity_id' => $activity?->id,
            'working_start_date' => $activity?->working_start_date,
            'working_end_date' => $activity?->working_end_date,
        ]);

        $chatId = $this->getCompanyChatId(
            $ticket->cpny_id,
            $ticket->ticket_type
        );

        if (!$chatId) {
            Log::warning(
                'WA Chat Group Not Found',
                [
                    'ticketid' => $ticket->ticketid,
                    'cpny_id' => $ticket->cpny_id,
                    'ticket_type' => $ticket->ticket_type,
                ]
            );

            return;
        }

        $requestDate = $ticket->ticketdate
            ? Carbon::parse(
                $ticket->ticketdate
            )->format('d-m-Y')
            : '-';

        $actionDate = $activity?->working_start_date
            ? Carbon::parse(
                $activity->working_start_date
            )->format('d-m-Y')
            : '-';

        $actionTime = $activity?->working_start_date
            ? Carbon::parse(
                $activity->working_start_date
            )->format('H:i')
            : '-';

        $plainDescr = html_entity_decode(
            strip_tags($responseDescr),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $message = "
PAKUWON SYSTEM
TICKET ORDER
=================
PROJECT : {$ticket->department_id}
LOCATION : {$ticket->location?->location_name}
SUB LOCATION : {$ticket->subLocation?->sub_location_name}

REQUEST DATE : {$requestDate}
ACTION DATE : {$actionDate}
ACTION TIME : {$actionTime}
PIC REQUEST : {$ticket->pic_ticket}
----------------------------------
NO TICKET - PKW : #{$ticket->ticketid}
USER COMPLAINT : {$ticket->created_by}
NO-HP USER : -
DEPARTMENT : {$ticket->department_id}
----------------------------------
JOBTYPE  : {$responseSummary}

Dear Team,
{$plainDescr}
----------------------------------
ORDER/MONTHLY : Monthly
";
        try {
            $result = $this->whatsapp->sendText(
                $chatId,
                $message
            );

            Log::info(
                'Ticket Envision WhatsApp Success',
                [
                    'ticketid' => $ticket->ticketid,
                    'cpny_id' => $ticket->cpny_id,
                    'chat_id' => $chatId,
                    'response' => $result,
                ]
            );
        } catch (\Throwable $e) {
            Log::error(
                'Ticket Envision WhatsApp Failed',
                [
                    'ticketid' => $ticket->ticketid,
                    'cpny_id' => $ticket->cpny_id,
                    'chat_id' => $chatId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );
        }
    }

    /**
     * A WO that was submitted from a Tenant Relation complaint ("Transfer to WO") pings the WhatsApp group of the
     * WO's company. Groups live in their own table (ms_wo_wa_setting), separate from the ticket groups: the
     * company's row first, the 'ALL' row as fallback.
     */
    public function woFromComplaintWhatsapp(\App\Models\TrWO $wo, string $complaintNbr): void
    {
        $chatId = \App\Models\MsWoWaSetting::chatIdFor((string) $wo->cpny_id);

        if (!$chatId) {
            Log::warning('WO WA Chat Group Not Found', ['woid' => $wo->woid, 'cpny_id' => $wo->cpny_id]);

            return;
        }

        $wo->loadMissing(['worktype', 'subworktype', 'location', 'sublocation']);

        $date = $wo->wodate ? Carbon::parse($wo->wodate)->format('d-m-Y') : '-';
        $purpose = trim(html_entity_decode(strip_tags((string) $wo->keperluan), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $message = "
PAKUWON SYSTEM
WO FROM TENANT COMPLAINT
=================
STATUS : WAITING APPROVAL
COMPANY : {$wo->cpny_id}
DEPARTMENT : {$wo->department_id}
LOCATION : {$wo->location?->location_name}
SUB LOCATION : {$wo->sublocation?->sub_location_name}

WO DATE : {$date}
JENIS PEKERJAAN : {$wo->worktype?->worktype_name} / {$wo->subworktype?->subworktype_name}
----------------------------------
NO WO : #{$wo->woid}
COMPLAINT : #{$complaintNbr}
REQUESTER : {$wo->created_by}
----------------------------------
{$purpose}
----------------------------------
";

        try {
            $result = $this->whatsapp->sendText($chatId, $message);

            Log::info('WO Complaint WhatsApp Success', ['woid' => $wo->woid, 'chat_id' => $chatId, 'response' => $result]);
        } catch (\Throwable $e) {
            Log::error('WO Complaint WhatsApp Failed', ['woid' => $wo->woid, 'chat_id' => $chatId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Eng/BS Ticket WhatsApp notification. Chat group is resolved from
     * ms_wa_setting scoped by the ticket's own ticket_type
     * (ENGSUPPORTTICKET / BSSUPPORTTICKET).
     */
    public function ticketWhatsapp(
        TrTicket $ticket,
        string $eventLabel,
        string $detail = ''
    ): void {
        if (
            $eventLabel !== 'CREATED'
            && in_array($ticket->ticket_type, self::CREATED_ONLY_WHATSAPP_TICKET_TYPES, true)
        ) {
            return;
        }

        if (
            in_array($ticket->ticket_type, self::ENG_WHATSAPP_TICKET_TYPES, true)
            && !in_array($eventLabel, self::ENG_ALLOWED_WHATSAPP_EVENTS, true)
        ) {
            return;
        }

        $chatId = $this->getCompanyChatId(
            $ticket->cpny_id,
            $ticket->ticket_type
        );

        if (!$chatId) {
            Log::warning(
                'WA Chat Group Not Found',
                [
                    'ticketid' => $ticket->ticketid,
                    'cpny_id' => $ticket->cpny_id,
                    'ticket_type' => $ticket->ticket_type,
                ]
            );

            return;
        }

        $ticket->loadMissing([
            'site',
            'location',
            'subLocation',
        ]);

        $requestDate = $ticket->ticketdate
            ? Carbon::parse(
                $ticket->ticketdate
            )->format('d-m-Y')
            : '-';

        $plainDetail = html_entity_decode(
            strip_tags($detail),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $ticketTypeLabel = match ($ticket->ticket_type) {
            'BSSUPPORTTICKET' => 'Ticket Building Service Support',
            'FOSUPPORTTICKET' => 'Ticket Fit Out Support',
            'ENGSUPPORTTICKET' => 'Ticket Engineering Support',
            default => 'TICKET OPR TEKNIK',
        };

        // BA_BS / BA_ENG / BA_FO store a ms_location id in location_id,
        // everything else (ENGSUPPORTTICKET / BSSUPPORTTICKET /
        // FOSUPPORTTICKET) stores a ms_site id.
        $isBaTicket = in_array($ticket->ticket_type, ['BA_BS', 'BA_ENG', 'BA_FO'], true);

        $locationName = $isBaTicket
            ? $ticket->location?->location_name
            : $ticket->site?->site_name;

        $message = "
PAKUWON SYSTEM
{$ticketTypeLabel}
=================
STATUS : {$eventLabel}
PROJECT : {$ticket->department_id}
LOCATION : {$locationName}
SUB LOCATION : {$ticket->subLocation?->sub_location_name}

TICKET DATE : {$requestDate}
PIC : {$ticket->pic_ticket}
----------------------------------
NO TICKET : #{$ticket->ticketid}
REQUESTER : {$ticket->created_by}
DEPARTMENT : {$ticket->department_id}
----------------------------------
SUMMARY : {$ticket->issue_summary}

{$plainDetail}
----------------------------------
";

        try {
            $result = $this->whatsapp->sendText(
                $chatId,
                $message
            );

            Log::info(
                'Ticket WhatsApp Success',
                [
                    'ticketid' => $ticket->ticketid,
                    'event' => $eventLabel,
                    'chat_id' => $chatId,
                    'response' => $result,
                ]
            );
        } catch (\Throwable $e) {
            Log::error(
                'Ticket WhatsApp Failed',
                [
                    'ticketid' => $ticket->ticketid,
                    'event' => $eventLabel,
                    'chat_id' => $chatId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );
        }
    }
}
