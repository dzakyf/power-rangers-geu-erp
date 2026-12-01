<?php

namespace Tests\Unit\CNS;

use App\CnsIsccAuditSetting;
use App\CnsIsccDocumentChecklist;
use App\Mail\IsccAuditReminderMail;
use App\Services\CNS\CnsPermissionService;
use App\Services\CNS\IsccAuditNotificationService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IsccAuditCalendarTest extends TestCase
{
    public function test_default_audit_date_is_valid_end_minus_60_days()
    {
        $checklist = new CnsIsccDocumentChecklist([
            'valid_end' => '2026-12-31',
        ]);

        $defaultDate = $checklist->defaultAuditDate();
        $this->assertNotNull($defaultDate);
        $this->assertSame('2026-11-01', $defaultDate->format('Y-m-d'));

        $emptyChecklist = new CnsIsccDocumentChecklist();
        $this->assertNull($emptyChecklist->defaultAuditDate());
    }

    public function test_effective_audit_date_prefers_override_when_present()
    {
        $checklist = new CnsIsccDocumentChecklist([
            'valid_end'           => '2026-12-31',
            'audit_date_override' => '2026-11-15',
        ]);

        $effective = $checklist->effectiveAuditDate();
        $this->assertNotNull($effective);
        $this->assertSame('2026-11-15', $effective->format('Y-m-d'));

        $checklist->audit_date_override = null;
        $this->assertSame('2026-11-01', $checklist->effectiveAuditDate()->format('Y-m-d'));
    }

    public function test_days_until_audit_returns_signed_day_counts()
    {
        $reference = Carbon::create(2026, 11, 20, 15, 30, 0);

        $h7 = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-27']);
        $this->assertSame(7, $h7->daysUntilAudit($reference));

        $h0 = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-20']);
        $this->assertSame(0, $h0->daysUntilAudit($reference));

        $overdue = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-17']);
        $this->assertSame(-3, $overdue->daysUntilAudit($reference));

        $noDate = new CnsIsccDocumentChecklist();
        $this->assertNull($noDate->daysUntilAudit($reference));
    }

    public function test_h7_window_check_matches_inclusive_range_and_respects_notified_timestamp()
    {
        $service = new IsccAuditNotificationService(new NotificationService());
        $today = Carbon::create(2026, 11, 20, 9, 0, 0);

        $dueToday = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-20']);
        $this->assertTrue($service->isWithinH7Window($dueToday, $today));

        $dueIn7Days = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-27']);
        $this->assertTrue($service->isWithinH7Window($dueIn7Days, $today));

        $dueIn8Days = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-28']);
        $this->assertFalse($service->isWithinH7Window($dueIn8Days, $today));

        $alreadyPassed = new CnsIsccDocumentChecklist(['audit_date_override' => '2026-11-19']);
        $this->assertFalse($service->isWithinH7Window($alreadyPassed, $today));

        $alreadyNotified = new CnsIsccDocumentChecklist([
            'audit_date_override' => '2026-11-25',
            'h7_notified_at'      => '2026-11-18 08:00:00',
        ]);
        $this->assertFalse($service->isWithinH7Window($alreadyNotified, $today));
    }

    public function test_send_for_checklist_skips_when_already_notified_unless_forced()
    {
        $service = new IsccAuditNotificationService(new NotificationService());

        $checklist = new CnsIsccDocumentChecklist([
            'certificate_no'      => 'ISCC-EU-Cert-123',
            'entity_name'         => 'PT Green Energi Utama',
            'valid_end'           => '2026-12-31',
            'h7_notified_at'      => '2026-11-19 08:00:00',
        ]);

        $result = $service->sendForChecklist($checklist, false);
        $this->assertTrue($result['skipped']);
        $this->assertSame('already_notified', $result['reason']);
        $this->assertSame(0, $result['on_system_count']);
    }

    public function test_audit_setting_normalizes_email_and_whatsapp_lists_for_wa_me()
    {
        $setting = new CnsIsccAuditSetting([
            'notification_emails'           => " qa@geu.co.id, ops@geu.co.id\nqa@geu.co.id\r\ncompliance@geu.co.id ",
            'notification_whatsapp_numbers' => "0812-3456-7890, +62 812 3456 7890\n0062811999888\r\n0899-111-222",
        ]);

        $this->assertSame([
            'qa@geu.co.id',
            'ops@geu.co.id',
            'compliance@geu.co.id',
        ], $setting->emailList());

        $this->assertSame([
            '6281234567890',
            '62811999888',
            '62899111222',
        ], $setting->whatsappList());

        $service = new IsccAuditNotificationService(new NotificationService());
        $checklist = (new CnsIsccDocumentChecklist())->forceFill([
            'id'             => 10,
            'certificate_no' => 'ISCC-2026-001',
            'entity_name'    => 'PT Green Energi Utama',
            'valid_end'      => '2026-12-31',
            'status'         => CnsIsccDocumentChecklist::STATUS_DRAFT,
        ]);

        $links = $service->buildWhatsappLinks($checklist, $setting->whatsappList(), Carbon::create(2026, 10, 25));
        $this->assertCount(3, $links);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $links[0]['url']);
        $this->assertStringContainsString('ISCC-2026-001', urldecode($links[0]['url']));
    }

    public function test_audit_reminder_mail_renders_with_checklist_details()
    {
        $checklist = (new CnsIsccDocumentChecklist())->forceFill([
            'id'             => 55,
            'certificate_no' => 'ISCC-CERT-055',
            'entity_name'    => 'PT Test Entity',
            'valid_end'      => '2026-12-31',
            'status'         => CnsIsccDocumentChecklist::STATUS_FINAL,
            'audit_notes'    => 'Siapkan dokumen audit',
        ]);

        $mail = new IsccAuditReminderMail($checklist, Carbon::create(2026, 10, 25));
        $rendered = $mail->render();

        $this->assertStringContainsString('ISCC-CERT-055', $rendered);
        $this->assertStringContainsString('PT Test Entity', $rendered);
        $this->assertStringContainsString('01 Nov 2026', $rendered);
        $this->assertStringContainsString('H-7', $rendered);
        $this->assertStringContainsString('cns-iscc-document-checklist/55', $rendered);
    }

    public function test_audit_calendar_routes_are_registered()
    {
        $this->assertTrue(Route::has('cns-iscc-audit-calendar.index'));
        $this->assertTrue(Route::has('cns-iscc-audit-calendar.events'));
        $this->assertTrue(Route::has('cns-iscc-audit-calendar.schedule.update'));
        $this->assertTrue(Route::has('cns-iscc-audit-calendar.settings.update'));
        $this->assertTrue(Route::has('cns-iscc-audit-calendar.notify'));
    }

    public function test_audit_calendar_menu_and_permissions_are_registered()
    {
        $this->assertTrue(CnsPermissionService::isCnsMenu('SI00359'));
        $this->assertSame('iscc_audit_calendar', CnsPermissionService::getSlug('SI00359'));
        $this->assertSame('SI00359', CnsPermissionService::getMenuId('iscc_audit_calendar'));
        $this->assertSame('cns.iscc_audit_calendar.view', CnsPermissionService::permissionName('SI00359', 'view'));
        $this->assertSame('cns.iscc_audit_calendar.edit', CnsPermissionService::permissionName('SI00359', 'edit'));

        $cnsMenus = require database_path('seeds/data/menu_lists_cns.php');
        $this->assertArrayHasKey('SI00359', $cnsMenus);
        $this->assertSame(
            ['Audit Calendar', 'cns-iscc-audit-calendar', 'CNS', 4, 'SS00100', 2],
            $cnsMenus['SI00359']
        );
    }
}
