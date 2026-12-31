<?php

namespace App\Console\Commands;

use App\Support\BackgroundQueueRunner;
use Illuminate\Console\Command;

class StartBackgroundQueueWorker extends Command
{
    protected $signature = 'queue:start-background
        {--restart : Restart the background queue worker if already running}
        {--stop : Stop the running background queue worker}
        {--status : Show whether a background queue worker is running}';

    protected $description = 'Start (or manage) a detached background queue:work process that stays alive after closing the terminal';

    public function handle(): int
    {
        if ($this->option('status')) {
            $pid = BackgroundQueueRunner::runningDaemonPid();
            if ($pid !== null) {
                $this->info("Background queue worker is running (PID: {$pid}).");
            } else {
                $this->warn('No background queue worker daemon is currently running (PDF exports will still auto-spawn on demand).');
            }

            return self::SUCCESS;
        }

        if ($this->option('stop')) {
            if (BackgroundQueueRunner::stopDaemonWorker()) {
                $this->info('Background queue worker stopped.');
            } else {
                $this->comment('No background queue worker was running.');
            }

            return self::SUCCESS;
        }

        if ($this->option('restart')) {
            BackgroundQueueRunner::stopDaemonWorker();
        } elseif (($existingPid = BackgroundQueueRunner::runningDaemonPid()) !== null) {
            $this->info("Background queue worker is already running (PID: {$existingPid}). Safe to close this terminal.");

            return self::SUCCESS;
        }

        $pid = BackgroundQueueRunner::startDetachedWorker(stopWhenEmpty: false, sleep: 3);

        if ($pid === null) {
            $this->error('Could not launch detached background process (check exec permissions or PHP binary path).');

            return self::FAILURE;
        }

        $this->info("Detached background queue worker started (PID: {$pid}).");
        $this->line('Logs: ' . storage_path('logs/queue-worker.log'));
        $this->line('You can now safely close this terminal.');

        return self::SUCCESS;
    }
}
