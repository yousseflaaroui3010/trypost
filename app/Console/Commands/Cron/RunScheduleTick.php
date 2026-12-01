<?php

declare(strict_types=1);

namespace App\Console\Commands\Cron;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;

#[Signature('cron:tick {--interval=5 : Minutes between two runs of the external cron}')]
#[Description('Run the scheduler as of the cron tick that started this run')]
class RunScheduleTick extends Command
{
    /**
     * An external cron that starts a container every few minutes can boot past
     * the minute it was started for, and `schedule:run` would then miss every
     * task due at that minute. The scheduler is evaluated at the tick instead:
     * every task is on the five-minute grid, so the tick is the floored minute.
     */
    public function handle(): int
    {
        $interval = max(1, (int) $this->option('interval'));
        $now = now();
        $tick = $now->startOfMinute()->subMinutes($now->minute % $interval);
        $frozenAt = Date::getTestNow();

        Date::setTestNow($tick);

        try {
            return $this->call('schedule:run');
        } finally {
            Date::setTestNow($frozenAt);
        }
    }
}
