<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;

test('copies every file of a disk to another under the same path', function () {
    Storage::fake('public');
    Storage::fake('s3');
    Storage::disk('public')->put('media/2026/a.jpg', 'a');
    Storage::disk('public')->put('avatars/b.png', 'b');

    $this->artisan('storage:copy-to-disk', ['from' => 'public', 'to' => 's3'])
        ->expectsOutput('copied=2 skipped=0 failed=0')
        ->assertSuccessful();

    expect(Storage::disk('s3')->get('media/2026/a.jpg'))->toBe('a')
        ->and(Storage::disk('s3')->get('avatars/b.png'))->toBe('b');
});

test('skips files already on the target disk', function () {
    Storage::fake('public');
    Storage::fake('s3');
    Storage::disk('public')->put('media/a.jpg', 'new');
    Storage::disk('s3')->put('media/a.jpg', 'kept');

    $this->artisan('storage:copy-to-disk', ['from' => 'public', 'to' => 's3'])
        ->expectsOutput('copied=0 skipped=1 failed=0')
        ->assertSuccessful();

    expect(Storage::disk('s3')->get('media/a.jpg'))->toBe('kept');
});

test('a dry run copies nothing', function () {
    Storage::fake('public');
    Storage::fake('s3');
    Storage::disk('public')->put('media/a.jpg', 'a');

    $this->artisan('storage:copy-to-disk', ['from' => 'public', 'to' => 's3', '--dry-run' => true])
        ->expectsOutput('copied=1 skipped=0 failed=0')
        ->assertSuccessful();

    expect(Storage::disk('s3')->exists('media/a.jpg'))->toBeFalse();
});
