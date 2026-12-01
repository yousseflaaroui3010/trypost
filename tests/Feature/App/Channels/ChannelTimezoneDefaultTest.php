<?php

declare(strict_types=1);

use App\Actions\SocialAccount\ApplyChannelDefaults;
use App\Models\SocialAccount;

test('a new channel starts in the configured channel time zone', function () {
    config(['trypost.channel_timezone' => 'America/Chicago']);
    $account = SocialAccount::factory()->facebook()->create();

    ApplyChannelDefaults::execute($account, 'Africa/Casablanca');

    expect($account->fresh()->timezone)->toBe('America/Chicago');
});

test('without a configured zone a new channel starts in its connector zone', function () {
    config(['trypost.channel_timezone' => null]);
    $account = SocialAccount::factory()->facebook()->create();

    ApplyChannelDefaults::execute($account, 'Africa/Casablanca');

    expect($account->fresh()->timezone)->toBe('Africa/Casablanca');
});
