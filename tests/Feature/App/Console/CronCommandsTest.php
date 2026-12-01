<?php

declare(strict_types=1);

use App\Enums\SocialAccount\Platform;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

test('cron queues lists every horizon queue once with the publishing queues first', function () {
    $queues = collect(config('horizon.defaults'))->pluck('queue')->flatten()->unique()->values();

    $this->artisan('cron:queues')
        ->expectsOutput(collect(Platform::enabledQueues())->merge($queues)->unique()->implode(','))
        ->assertSuccessful();
});

test('cron tick runs the scheduler as of the five minute tick it was started for', function () {
    Artisan::command('schedule:run', function () {
        $this->line(now()->toDateTimeString());
    });

    $this->travelTo(now('UTC')->startOfHour()->addMinutes(11)->addSeconds(40));

    $this->artisan('cron:tick')
        ->expectsOutput(now('UTC')->startOfHour()->addMinutes(10)->toDateTimeString())
        ->assertSuccessful();

    expect(now()->minute)->toBe(11);
});

test('cron tick follows the interval it is given', function () {
    Artisan::command('schedule:run', function () {
        $this->line(now()->toDateTimeString());
    });

    $this->travelTo(now('UTC')->startOfHour()->addMinutes(29));

    $this->artisan('cron:tick', ['--interval' => 15])
        ->expectsOutput(now('UTC')->startOfHour()->addMinutes(15)->toDateTimeString())
        ->assertSuccessful();
});

test('every scheduled task is due on a five minute tick', function () {
    $offGrid = collect(app(Schedule::class)->events())
        ->reject(function (Event $event): bool {
            $minute = explode(' ', $event->expression)[0];

            if ($minute === '*') {
                return true;
            }

            return collect(explode(',', $minute))->every(
                fn (string $part): bool => (int) ltrim($part, '*/') % 5 === 0,
            );
        })
        ->map(fn (Event $event): string => "{$event->expression} {$event->description}");

    expect($offGrid->all())->toBe([]);
});

test('the daily analytics tasks run on their cron tick', function (string $at, string $command) {
    $tick = now('UTC')->startOfDay()->setTimeFromTimeString($at);
    $this->travelTo($tick->addMinutes(4)->addSeconds(50));
    $due = [];

    Artisan::command('schedule:run', function () use (&$due) {
        $due = collect(app(Schedule::class)->dueEvents(app()))
            ->map(fn (Event $event): string => (string) ($event->command ?? $event->description))
            ->all();
    });

    $this->artisan('cron:tick')->assertSuccessful();

    expect(collect($due)->contains(fn (string $line): bool => str_contains($line, $command)))->toBeTrue();
})->with([
    'account snapshots' => ['02:00', 'analytics:dispatch-account-daily'],
    'publication metrics' => ['03:00', 'analytics:dispatch-publication-metrics'],
    'finalize snapshots' => ['23:30', 'analytics:finalize-account-daily'],
    'finalize recovery' => ['00:30', 'analytics:finalize-account-daily-recovery'],
    'publication discovery' => ['00:00', 'analytics:dispatch-publication-discovery'],
]);
