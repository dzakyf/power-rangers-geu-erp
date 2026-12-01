<?php

namespace App\Console\Commands\CNS;

use App\Services\CNS\IsccAuditNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendIsccAuditH7ReminderCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cns:iscc-audit-h7-reminder {--date= : Optional reference date (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send H-7 ISCC Recertification Audit reminders (on-system, email, and WhatsApp log)';

    public function handle(IsccAuditNotificationService $notificationService)
    {
        $referenceDate = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : null;

        $dueSchedules = $notificationService->findDueSchedules($referenceDate);

        if ($dueSchedules->isEmpty()) {
            $this->info('No ISCC recertification audit schedules due within H-7.');
            return 0;
        }

        $sentCount = 0;
        foreach ($dueSchedules as $checklist) {
            $result = $notificationService->sendForChecklist($checklist, false, $referenceDate);
            if (empty($result['skipped'])) {
                $sentCount++;
                $this->info("Reminder processed for checklist #{$checklist->id} ({$checklist->certificate_no}): {$result['on_system_count']} on-system, email=" . ($result['email_sent'] ? 'sent' : 'none/failed'));
            }
        }

        $this->info("Completed ISCC audit H-7 reminders: {$sentCount} processed.");

        return 0;
    }
}
