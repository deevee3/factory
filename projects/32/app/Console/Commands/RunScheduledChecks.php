<?php

namespace App\Console\Commands;

use App\Services\TriggerCheck;
use Illuminate\Console\Command;

class RunScheduledChecks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'app32:run-checks';

    /**
     * The console command description.
     */
    protected $description = 'Run the trigger rules against every active target of a Pilot account (scheduled every 15 minutes).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (new TriggerCheck())->runScheduled();

        $this->info('Ran checks for '.$count.' active target(s).');

        return self::SUCCESS;
    }
}
