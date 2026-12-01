<?php

namespace App\Services\CNS;

use App\CnsIsccAuditSetting;
use App\CnsIsccDocumentChecklist;
use App\Mail\IsccAuditReminderMail;
use App\Services\NotificationService;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IsccAuditNotificationService
{
    /** @var NotificationService */
    private $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Find checklists not yet H-7 notified whose effective audit date falls within [today, today + 7 days].
     */
    public function findDueSchedules(?Carbon $today = null): Collection
    {
        return CnsIsccDocumentChecklist::query()
            ->whereNull('h7_notified_at')
            ->where(function ($q) {
                $q->whereNotNull('audit_date_override')
                    ->orWhereNotNull('valid_end');
            })
            ->get()
            ->filter(function (CnsIsccDocumentChecklist $checklist) use ($today) {
                return $this->isWithinH7Window($checklist, $today);
            })
            ->values();
    }

    /**
     * Determine whether a checklist is pending H-7 notification and falls within [today, today + 7 days].
     */
    public function isWithinH7Window(CnsIsccDocumentChecklist $checklist, ?Carbon $today = null): bool
    {
        if ($checklist->h7_notified_at !== null) {
            return false;
        }

        $auditDate = $checklist->effectiveAuditDate();
        if (!$auditDate) {
            return false;
        }

        $windowStart = ($today ? $today->copy() : Carbon::today())->startOfDay();
        $windowEnd = $windowStart->copy()->addDays(7)->endOfDay();

        return $auditDate->copy()->startOfDay()->between($windowStart, $windowEnd);
    }

    /**
     * Dispatch on-system, email, and WhatsApp log notifications for a checklist.
     */
    public function sendForChecklist(CnsIsccDocumentChecklist $checklist, bool $force = false, ?Carbon $referenceDate = null): array
    {
        if (!$force && $checklist->h7_notified_at !== null) {
            return [
                'skipped'          => true,
                'reason'           => 'already_notified',
                'checklist_id'     => $checklist->id,
                'certificate_no'   => $checklist->certificate_no,
                'on_system_count'  => 0,
                'email_recipients' => [],
                'email_sent'       => false,
                'email_error'      => null,
                'whatsapp_numbers' => [],
                'wa_logged'        => false,
            ];
        }

        $effectiveDate = $checklist->effectiveAuditDate();
        $daysUntil = $checklist->daysUntilAudit($referenceDate);
        $message = $this->buildReminderMessage($checklist, $referenceDate);
        $checklistUrl = $checklist->id
            ? route('cns-iscc-document-checklist.show', $checklist->id)
            : url('cns-iscc-document-checklist');

        // 1. On-system notification to deduplicated active CNS-role users
        $userIds = $this->resolveActiveCnsUserIds();
        $title = Str::limit('Reminder Audit ISCC: ' . ($checklist->certificate_no ?: '-'), 100, '...');
        $senderId = auth()->check() ? (string) auth()->id() : null;
        $metadata = [
            'checklist_id'         => $checklist->id,
            'certificate_no'       => $checklist->certificate_no,
            'entity_name'          => $checklist->entity_name,
            'effective_audit_date' => $effectiveDate ? $effectiveDate->format('Y-m-d') : null,
            'days_until_audit'     => $daysUntil,
            'url'                  => $checklistUrl,
        ];

        $onSystemCount = 0;
        foreach ($userIds as $userId) {
            $this->notificationService->makeNotification(
                $title,
                $message,
                'iscc_audit_reminder',
                $senderId,
                (string) $userId,
                'SENT',
                $metadata
            );
            $onSystemCount++;
        }

        // 2. Email notifications to configured recipients
        $setting = CnsIsccAuditSetting::current();
        $validEmails = array_values(array_filter($setting->emailList(), function ($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        }));

        $emailSent = false;
        $emailError = null;
        if (!empty($validEmails)) {
            try {
                Mail::to($validEmails)->send(new IsccAuditReminderMail($checklist, $referenceDate));
                $emailSent = true;
            } catch (\Throwable $e) {
                $emailError = $e->getMessage();
                Log::error('Failed sending ISCC audit reminder email', [
                    'checklist_id'   => $checklist->id,
                    'certificate_no' => $checklist->certificate_no,
                    'recipients'     => $validEmails,
                    'error'          => $emailError,
                ]);
            }
        }

        // 3. WhatsApp DB/application log (no external WA API call)
        $whatsappNumbers = $setting->whatsappList();
        $waLinks = $this->buildWhatsappLinks($checklist, $whatsappNumbers, $referenceDate);

        Log::info('ISCC Audit H-7 WhatsApp reminder logged', [
            'checklist_id'         => $checklist->id,
            'certificate_no'       => $checklist->certificate_no,
            'entity_name'          => $checklist->entity_name,
            'effective_audit_date' => $effectiveDate ? $effectiveDate->format('Y-m-d') : null,
            'days_until_audit'     => $daysUntil,
            'whatsapp_numbers'     => $whatsappNumbers,
            'wa_links'             => $waLinks,
            'message'              => $message,
        ]);

        $now = Carbon::now();
        $checklist->wa_logged_at = $now;
        $checklist->h7_notified_at = $now;
        $checklist->save();

        return [
            'skipped'          => false,
            'checklist_id'     => $checklist->id,
            'certificate_no'   => $checklist->certificate_no,
            'on_system_count'  => $onSystemCount,
            'email_recipients' => $validEmails,
            'email_sent'       => $emailSent,
            'email_error'      => $emailError,
            'whatsapp_numbers' => $whatsappNumbers,
            'wa_logged'        => true,
        ];
    }

    /**
     * Build a human-readable reminder message shared by on-system notifications and wa.me links.
     */
    public function buildReminderMessage(CnsIsccDocumentChecklist $checklist, ?Carbon $referenceDate = null): string
    {
        $effectiveDate = $checklist->effectiveAuditDate();
        $dateText = $effectiveDate ? $effectiveDate->format('d M Y') : '-';
        $countdown = IsccAuditReminderMail::formatCountdownLabel($checklist->daysUntilAudit($referenceDate));
        $certNo = $checklist->certificate_no ?: '-';
        $entity = $checklist->entity_name ?: '-';

        return "Reminder ISCC Recertification Audit untuk {$entity} (Sertifikat {$certNo}). Tanggal audit: {$dateText} ({$countdown}). Status checklist: {$checklist->status}.";
    }

    /**
     * Build wa.me click-to-chat URLs for the configured normalized WhatsApp numbers.
     */
    public function buildWhatsappLinks(CnsIsccDocumentChecklist $checklist, array $whatsappNumbers, ?Carbon $referenceDate = null): array
    {
        if (empty($whatsappNumbers)) {
            return [];
        }

        $text = rawurlencode($this->buildReminderMessage($checklist, $referenceDate));
        $links = [];

        foreach ($whatsappNumbers as $number) {
            $links[] = [
                'number' => $number,
                'url'    => "https://wa.me/{$number}?text={$text}",
            ];
        }

        return $links;
    }

    /**
     * Resolve active user IDs belonging to CNS roles/menus, deduplicated by user ID.
     */
    public function resolveActiveCnsUserIds(): array
    {
        if (!Schema::hasTable('users')) {
            return [];
        }

        $cnsRoleIds = $this->resolveCnsRoleIds();
        $userIds = [];

        if (!empty($cnsRoleIds) && Schema::hasTable('model_has_roles')) {
            $roleUserIds = DB::table('model_has_roles')
                ->join('users', 'model_has_roles.model_id', '=', 'users.id')
                ->whereIn('model_has_roles.role_id', $cnsRoleIds)
                ->where('model_has_roles.model_type', User::class)
                ->where('users.Status', 'ACTIVE')
                ->pluck('users.id')
                ->all();

            $userIds = array_merge($userIds, $roleUserIds);
        }

        if (Schema::hasTable('model_has_permissions') && Schema::hasTable('permissions')) {
            $cnsMenuIds = Schema::hasTable('menu_lists')
                ? DB::table('menu_lists')->where('Modules', 'CNS')->pluck('Menu_ID')->all()
                : [];

            $directUserIds = DB::table('model_has_permissions')
                ->join('permissions', 'model_has_permissions.permission_id', '=', 'permissions.id')
                ->join('users', 'model_has_permissions.model_id', '=', 'users.id')
                ->where('model_has_permissions.model_type', User::class)
                ->where('users.Status', 'ACTIVE')
                ->where(function ($q) use ($cnsMenuIds) {
                    $q->where('permissions.name', 'like', 'cns.%');
                    if (!empty($cnsMenuIds)) {
                        $q->orWhereIn('permissions.menu_id', $cnsMenuIds);
                    }
                })
                ->pluck('users.id')
                ->all();

            $userIds = array_merge($userIds, $directUserIds);
        }

        // Include active users whose primary module is CNS if no role assignment synced yet
        $mainMenuUserIds = DB::table('users')
            ->where('Status', 'ACTIVE')
            ->where('Main_Menu', 'CNS')
            ->pluck('id')
            ->all();

        $userIds = array_merge($userIds, $mainMenuUserIds);

        return array_values(array_unique(array_map('intval', $userIds)));
    }

    /**
     * Collect role IDs associated with CNS via roles.Modules = 'CNS' or CNS permissions/menus.
     */
    private function resolveCnsRoleIds(): array
    {
        if (!Schema::hasTable('roles')) {
            return [];
        }

        $roleIds = [];
        $cnsMenuIds = Schema::hasTable('menu_lists')
            ? DB::table('menu_lists')->where('Modules', 'CNS')->pluck('Menu_ID')->all()
            : [];

        if (Schema::hasColumn('roles', 'Modules')) {
            $moduleRoleIds = DB::table('roles')
                ->where('Modules', 'CNS')
                ->pluck('id')
                ->all();
            $roleIds = array_merge($roleIds, $moduleRoleIds);
        }

        if (!empty($cnsMenuIds) && Schema::hasColumn('roles', 'menu_id')) {
            $menuRoleIds = DB::table('roles')
                ->whereIn('menu_id', $cnsMenuIds)
                ->pluck('id')
                ->all();
            $roleIds = array_merge($roleIds, $menuRoleIds);
        }

        if (Schema::hasTable('role_has_permissions') && Schema::hasTable('permissions')) {
            $permRoleIds = DB::table('role_has_permissions')
                ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
                ->where(function ($q) use ($cnsMenuIds) {
                    $q->where('permissions.name', 'like', 'cns.%');
                    if (!empty($cnsMenuIds)) {
                        $q->orWhereIn('permissions.menu_id', $cnsMenuIds);
                    }
                })
                ->pluck('role_has_permissions.role_id')
                ->all();

            $roleIds = array_merge($roleIds, $permRoleIds);
        }

        return array_values(array_unique(array_map('intval', $roleIds)));
    }
}
