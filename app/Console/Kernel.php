<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')
        //          ->hourly();

        $schedule->command('permits:send-expiry-reminders')->dailyAt('07:00');
        $schedule->command('vehicle:send-document-reminders')->dailyAt('07:30');
        $schedule->command('vehicle:check-maintenance-schedules')->dailyAt('07:40');
        $schedule->command('it-maintenance:process-schedules')->dailyAt('07:15')->withoutOverlapping();
        $schedule->command('roster:generate-schedules --days=30')->dailyAt('01:00');
        $schedule->command('performance:send-pip-reminders')->weeklyOn(1, '08:00'); // Setiap Senin Pukul 08:00
        $schedule->command('performance:send-probation-reminders')->dailyAt('07:45');
        $schedule->command('sanctions:auto-expire')->dailyAt('00:01');
        $schedule->command('exit-clearance:sync-resigned')->dailyAt('00:05');
        $schedule->command('approval:check-sla')->hourly();
        $schedule->command('cns:iscc-audit-h7-reminder')->dailyAt('08:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
