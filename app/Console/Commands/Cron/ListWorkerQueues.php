<?php

declare(strict_types=1);

namespace App\Console\Commands\Cron;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cron:queues')]
#[Description('Print every queue Horizon works, publishing first, for a single queue:work')]
class ListWorkerQueues extends Command
{
    public function handle(): int
    {
        $supervisors = collect(config('horizon.defaults'));

        $queues = collect(data_get($supervisors->pull('social-publishing'), 'queue', []))
            ->merge($supervisors->pluck('queue')->flatten())
            ->unique()
            ->values();

        $this->line($queues->implode(','));

        return self::SUCCESS;
    }
}
