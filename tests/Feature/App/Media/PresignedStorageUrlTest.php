<?php

declare(strict_types=1);

use App\Dto\MediaItem;
use App\Models\Post;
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

test('a post read days after it was saved hands out a freshly signed url', function () {
    $this->travelTo(now('UTC')->startOfHour());
    $post = Post::factory()->create([
        'media' => [[
            'id' => 'media-1',
            'path' => 'media/a.jpg',
            'url' => Storage::disk('s3')->url('media/a.jpg'),
            'mime_type' => 'image/jpeg',
            'meta' => ['cover' => ['path' => 'media/cover.jpg', 'url' => Storage::disk('s3')->url('media/cover.jpg')]],
        ]],
    ]);

    $this->travelTo(now('UTC')->addDays(8));
    config(['filesystems.default' => 's3']);
    $item = $post->fresh()->media[0];
    $signedNow = 'X-Amz-Date='.now('UTC')->startOfHour()->format('Ymd\THis\Z');

    expect($item['url'])->toContain($signedNow)
        ->and(data_get($item, 'meta.cover.url'))->toContain($signedNow)
        ->and(MediaItem::fromArray($item)->url)->toContain($signedNow)
        ->and(MediaItem::fromArray($item)->cover()->url)->toContain($signedNow);
});

test('a disk that does not presign keeps the stored url', function () {
    config(['filesystems.default' => 'public']);

    $post = Post::factory()->create([
        'media' => [['id' => 'media-1', 'path' => 'media/a.jpg', 'url' => 'https://cdn.example.test/media/a.jpg', 'mime_type' => 'image/jpeg']],
    ]);

    expect($post->fresh()->media[0]['url'])->toBe('https://cdn.example.test/media/a.jpg');
});
