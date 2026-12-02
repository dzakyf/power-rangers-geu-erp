<?php

namespace App\Console\Commands;

use App\Services\GA\ItMaintenanceReminderService;
use Illuminate\Console\Command;

class ProcessItMaintenanceScheduleCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'it-maintenance:process-schedules {--force : Abaikan log reminder sebelumnya dan kirim ulang}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluasi jadwal Preventive Maintenance IT, buat Work Order otomatis, dan kirim reminder multi-channel.';

    /** @var ItMaintenanceReminderService */
    protected $reminderService;

    public function __construct(ItMaintenanceReminderService $reminderService)
    {
        parent::__construct();
        $this->reminderService = $reminderService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $force = (bool) $this->option('force');
        $stats = $this->reminderService->processDueSchedules($force);

        $this->info(sprintf(
            'IT PM schedules processed. Evaluated: %d, WO: %d, In-App: %d, Email: %d, WhatsApp: %d, Telegram: %d, Skipped: %d, Failed: %d.',
            $stats['evaluated'],
            $stats['wo_created_or_matched'],
            $stats['in_app'],
            $stats['email'],
            $stats['whatsapp'],
            $stats['telegram'],
            $stats['skipped'],
            $stats['failed']
        ));

        return 0;
    }
}
