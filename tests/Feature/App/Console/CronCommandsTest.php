<?php

declare(strict_types=1);

use App\Enums\SocialAccount\Platform;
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
