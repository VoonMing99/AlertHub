<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\AlertMetrics\DigestScheduler;

class ScheduleAlertDigests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'alerts:schedule-digests 
        {projectId} 
        {--date=} 
        {--type=daily}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Schedule alert digest jobs for a project';

    /**
     * Execute the console command.
     * 
     * @param  DigestScheduler  $digestScheduler  Service responsible for scheduling digests
     * @return int                                  Exit status code
     */
    public function handle(DigestScheduler $digestScheduler): int
    {
        $date = $this->option('date') ?? now()->toDateString();

        $count = $digestScheduler->scheduleDigests(
            projectId: (int) $this->argument('projectId'),
            date: $date,
            digestType: $this->option('type'),
        );

        $this->info("Scheduled {$count} digest(s).");

        return self::SUCCESS;
    }
}
