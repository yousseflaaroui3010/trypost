<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Support\Facades\Storage;

/**
 * Media items keep the url they were saved with, but a presigned url expires
 * (PresignedS3Adapter): on a presigning disk the url is signed again from the
 * item's path each time it is read, so a post published days after it was
 * saved never hands a network an expired link.
 */
class StoredMediaUrl
{
    public static function for(string $path, string $storedUrl): string
    {
        if (blank($path) || ! Storage::disk() instanceof PresignedS3Adapter) {
            return $storedUrl;
        }

        return Storage::url($path);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function refresh(array $item): array
    {
        $item['url'] = self::for((string) data_get($item, 'path', ''), (string) data_get($item, 'url', ''));

        if (is_array(data_get($item, 'meta.cover'))) {
            data_set($item, 'meta.cover.url', self::for(
                (string) data_get($item, 'meta.cover.path', ''),
                (string) data_get($item, 'meta.cover.url', ''),
            ));
        }

        return $item;
    }
}
