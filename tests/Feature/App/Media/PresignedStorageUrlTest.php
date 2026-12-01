<?php

declare(strict_types=1);

use App\Support\Media\PresignedS3Adapter;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['filesystems.disks.s3' => [
        'driver' => 's3',
        'key' => 'test-key',
        'secret' => 'test-secret',
        'region' => 'auto',
        'bucket' => 'media',
        'endpoint' => 'https://storage.example.test',
        'use_path_style_endpoint' => false,
        'presigned_urls' => true,
    ]]);
    Storage::forgetDisk('s3');
});

test('a private bucket serves presigned urls', function () {
    $this->travelTo(now('UTC')->startOfHour()->addMinutes(20));

    $url = Storage::disk('s3')->url('media/a.jpg');

    expect(Storage::disk('s3'))->toBeInstanceOf(PresignedS3Adapter::class)
        ->and($url)->toStartWith('https://media.storage.example.test/media/a.jpg?')
        ->and($url)->toContain('X-Amz-Signature=')
        ->and($url)->toContain('X-Amz-Expires='.(PresignedS3Adapter::LIFETIME_DAYS * 86400))
        ->and($url)->toContain('X-Amz-Date='.now('UTC')->startOfHour()->format('Ymd\THis\Z'));
});

test('a file keeps one url within the hour and gets a new one the next hour', function () {
    $this->travelTo(now('UTC')->startOfHour()->addMinutes(5));
    $first = Storage::disk('s3')->url('media/a.jpg');

    $this->travelTo(now('UTC')->startOfHour()->addMinutes(50));
    $sameHour = Storage::disk('s3')->url('media/a.jpg');

    $this->travelTo(now('UTC')->addHour());
    $nextHour = Storage::disk('s3')->url('media/a.jpg');

    expect($sameHour)->toBe($first)
        ->and($nextHour)->not->toBe($first);
});

test('a public bucket keeps plain urls', function () {
    config(['filesystems.disks.s3.presigned_urls' => false]);
    Storage::forgetDisk('s3');

    expect(Storage::disk('s3')->url('media/a.jpg'))
        ->toBe('https://media.storage.example.test/media/a.jpg');
});
