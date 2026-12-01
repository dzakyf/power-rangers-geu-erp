<?php

namespace App\Http\Controllers\CNS;

use App\CnsIsccAuditSetting;
use App\CnsIsccDocumentChecklist;
use App\Http\Controllers\Controller;
use App\Mail\IsccAuditReminderMail;
use App\Services\CNS\IsccAuditNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IsccAuditCalendarController extends Controller
{
    public function index(IsccAuditNotificationService $notificationService)
    {
        $setting = CnsIsccAuditSetting::current();
        $waNumbers = $setting->whatsappList();
        $emailList = $setting->emailList();

        $checklists = $this->baseQuery()
            ->withCount(['files as filled_items_count' => function ($q) {
                $q->select(DB::raw('COUNT(DISTINCT item_code)'));
            }])
            ->get();

        $schedules = $checklists
            ->map(function (CnsIsccDocumentChecklist $checklist) use ($waNumbers, $notificationService) {
                return $this->serializeSchedule($checklist, $waNumbers, $notificationService);
            })
            ->sortBy(function (array $item) {
                return $item['effective_audit_date'] ?? '9999-12-31';
            })
            ->values();

        return view('cns.iscc-audit-calendar.index', [
            'schedules' => $schedules,
            'setting'   => $setting,
            'waNumbers' => $waNumbers,
            'emailList' => $emailList,
        ]);
    }

    public function events(Request $request, IsccAuditNotificationService $notificationService)
    {
        $setting = CnsIsccAuditSetting::current();
        $waNumbers = $setting->whatsappList();

        $startBound = null;
        if ($request->filled('start')) {
            try {
                $startBound = Carbon::parse($request->input('start'))->startOfDay();
            } catch (\Throwable $e) {
                $startBound = null;
            }
        }

        $endBound = null;
        if ($request->filled('end')) {
            try {
                $endBound = Carbon::parse($request->input('end'))->endOfDay();
            } catch (\Throwable $e) {
                $endBound = null;
            }
        }

        $checklists = $this->baseQuery()
            ->withCount(['files as filled_items_count' => function ($q) {
                $q->select(DB::raw('COUNT(DISTINCT item_code)'));
            }])
            ->get();

        $events = [];

        foreach ($checklists as $checklist) {
            $effectiveDate = $checklist->effectiveAuditDate();
            if (!$effectiveDate) {
                continue;
            }

            if ($startBound && $effectiveDate->copy()->startOfDay()->lt($startBound)) {
                continue;
            }
            if ($endBound && $effectiveDate->copy()->startOfDay()->gt($endBound)) {
                continue;
            }

            $serialized = $this->serializeSchedule($checklist, $waNumbers, $notificationService);
            $cert = $checklist->certificate_no ?: ('Checklist #' . $checklist->id);
            $entity = $checklist->entity_name ?: '-';

            $events[] = [
                'id'              => $checklist->id,
                'title'           => "{$cert} — {$entity}",
                'start'           => $serialized['effective_audit_date'],
                'allDay'          => true,
                'color'           => $serialized['color'],
                'backgroundColor' => $serialized['color'],
                'borderColor'     => $serialized['color'],
                'textColor'       => '#ffffff',
                'extendedProps'   => $serialized,
            ];
        }

        return response()->json($events);
    }

    public function updateSchedule(Request $request, $id)
    {
        $checklist = $this->findAuthorizedChecklist($id);

        $validated = $request->validate([
            'audit_date_override' => 'nullable|date',
            'audit_notes'         => 'nullable|string|max:2000',
        ]);

        $newOverride = !empty($validated['audit_date_override'])
            ? Carbon::parse($validated['audit_date_override'])->format('Y-m-d')
            : null;
        $oldOverride = $checklist->audit_date_override
            ? $checklist->audit_date_override->format('Y-m-d')
            : null;

        $user = auth()->user();
        $checklist->audit_date_override = $newOverride;
        $checklist->audit_notes = isset($validated['audit_notes']) && trim($validated['audit_notes']) !== ''
            ? trim($validated['audit_notes'])
            : null;
        $checklist->updated_by = $user->username ?? $user->name ?? null;

        // Reset automatic H-7 lock if the scheduled audit date was changed
        if ($oldOverride !== $newOverride) {
            $checklist->h7_notified_at = null;
        }

        $checklist->save();

        return redirect()
            ->back()
            ->with('success', 'Jadwal audit untuk sertifikat ' . $checklist->certificate_no . ' berhasil diperbarui.');
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'notification_emails'           => 'nullable|string|max:5000',
            'notification_whatsapp_numbers' => 'nullable|string|max:5000',
        ]);

        $rawEmails = $validated['notification_emails'] ?? null;
        if ($rawEmails !== null && trim($rawEmails) !== '') {
            $probe = new CnsIsccAuditSetting(['notification_emails' => $rawEmails]);
            $invalidEmails = array_values(array_filter($probe->emailList(), function ($email) {
                return filter_var($email, FILTER_VALIDATE_EMAIL) === false;
            }));

            if (!empty($invalidEmails)) {
                return redirect()
                    ->back()
                    ->withErrors([
                        'notification_emails' => 'Format email tidak valid: ' . implode(', ', $invalidEmails),
                    ])
                    ->withInput();
            }
        }

        $user = auth()->user();
        $setting = CnsIsccAuditSetting::query()->first() ?? new CnsIsccAuditSetting();
        $setting->notification_emails = $rawEmails;
        $setting->notification_whatsapp_numbers = $validated['notification_whatsapp_numbers'] ?? null;
        $setting->updated_by = $user->username ?? $user->name ?? null;
        $setting->save();

        return redirect()
            ->back()
            ->with('success', 'Pengaturan penerima notifikasi Audit Calendar berhasil disimpan.');
    }

    public function sendNotification($id, IsccAuditNotificationService $notificationService)
    {
        $checklist = $this->findAuthorizedChecklist($id);
        $summary = $notificationService->sendForChecklist($checklist, true);

        $emailCount = count($summary['email_recipients'] ?? []);
        $waCount = count($summary['whatsapp_numbers'] ?? []);

        if (!empty($summary['email_error'])) {
            $emailStatus = 'Email gagal dikirim (' . $summary['email_error'] . ')';
        } elseif (!empty($summary['email_sent'])) {
            $emailStatus = "Email terkirim ke {$emailCount} alamat";
        } else {
            $emailStatus = 'Tidak ada penerima email aktif';
        }

        $message = sprintf(
            'Notifikasi manual untuk %s selesai: %d notifikasi sistem (user CNS), %s, log WhatsApp dicatat (%d nomor).',
            $checklist->certificate_no,
            (int) ($summary['on_system_count'] ?? 0),
            $emailStatus,
            $waCount
        );

        return redirect()
            ->back()
            ->with('success', $message);
    }

    private function serializeSchedule(
        CnsIsccDocumentChecklist $checklist,
        array $waNumbers,
        IsccAuditNotificationService $notificationService
    ): array {
        $defaultDate = $checklist->defaultAuditDate();
        $effectiveDate = $checklist->effectiveAuditDate();
        $daysUntil = $checklist->daysUntilAudit();

        if ($daysUntil !== null && $daysUntil <= 7) {
            $urgency = 'danger';
            $color = '#dc3545';
        } elseif ($daysUntil !== null && $daysUntil <= 30) {
            $urgency = 'warning';
            $color = '#f59e0b';
        } elseif ($daysUntil !== null) {
            $urgency = 'primary';
            $color = '#2563eb';
        } else {
            $urgency = 'secondary';
            $color = '#64748b';
        }

        return [
            'id'                           => $checklist->id,
            'certificate_no'               => $checklist->certificate_no,
            'entity_name'                  => $checklist->entity_name,
            'jenis_audit'                  => $checklist->jenis_audit ?: CnsIsccDocumentChecklist::JENIS_AUDIT_EXTERNAL,
            'status'                       => $checklist->status ?: CnsIsccDocumentChecklist::STATUS_DRAFT,
            'valid_start'                  => $checklist->valid_start ? $checklist->valid_start->format('Y-m-d') : null,
            'valid_end'                    => $checklist->valid_end ? $checklist->valid_end->format('Y-m-d') : null,
            'valid_end_formatted'          => $checklist->valid_end ? $checklist->valid_end->format('d M Y') : '-',
            'default_audit_date'           => $defaultDate ? $defaultDate->format('Y-m-d') : null,
            'default_audit_date_formatted' => $defaultDate ? $defaultDate->format('d M Y') : '-',
            'audit_date_override'          => $checklist->audit_date_override ? $checklist->audit_date_override->format('Y-m-d') : null,
            'effective_audit_date'         => $effectiveDate ? $effectiveDate->format('Y-m-d') : null,
            'effective_audit_date_formatted' => $effectiveDate ? $effectiveDate->format('d M Y') : '-',
            'is_overridden'                => $checklist->audit_date_override !== null,
            'days_until_audit'             => $daysUntil,
            'countdown_label'              => IsccAuditReminderMail::formatCountdownLabel($daysUntil),
            'urgency'                      => $urgency,
            'color'                        => $color,
            'audit_notes'                  => $checklist->audit_notes,
            'h7_notified_at'               => $checklist->h7_notified_at ? $checklist->h7_notified_at->format('d M Y H:i') : null,
            'wa_logged_at'                 => $checklist->wa_logged_at ? $checklist->wa_logged_at->format('d M Y H:i') : null,
            'filled_items_count'           => (int) ($checklist->filled_items_count ?? 0),
            'total_items'                  => count(CnsIsccDocumentChecklist::ITEMS),
            'checklist_url'                => route('cns-iscc-document-checklist.show', $checklist->id),
            'update_schedule_url'          => route('cns-iscc-audit-calendar.schedule.update', $checklist->id),
            'send_notification_url'        => route('cns-iscc-audit-calendar.notify', $checklist->id),
            'wa_links'                     => $notificationService->buildWhatsappLinks($checklist, $waNumbers),
        ];
    }

    private function baseQuery()
    {
        $location = auth()->user()->Location ?? null;

        return CnsIsccDocumentChecklist::query()
            ->when($location, function ($q, $loc) {
                $q->where('location', $loc);
            });
    }

    private function findAuthorizedChecklist($id): CnsIsccDocumentChecklist
    {
        return $this->baseQuery()->findOrFail($id);
    }
}
