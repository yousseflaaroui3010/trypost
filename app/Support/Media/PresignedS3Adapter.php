<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Filesystem\AwsS3V3Adapter;

/**
 * A private bucket (Railway Buckets have no public access) can only be read
 * through presigned URLs, so `url()` presigns. The signature starts at the top
 * of the hour, so a file keeps one URL for that hour and browsers cache it.
 */
class PresignedS3Adapter extends AwsS3V3Adapter
{
    public const int LIFETIME_DAYS = 6;

    public function url($path): string
    {
        $signedAt = now()->startOfHour();

        $command = $this->client->getCommand('GetObject', [
            'Bucket' => $this->config['bucket'],
            'Key' => $this->prefixer->prefixPath($path),
        ]);

        return (string) $this->client->createPresignedRequest(
            $command,
            $signedAt->addDays(self::LIFETIME_DAYS)->getTimestamp(),
            ['start_time' => $signedAt->getTimestamp()],
        )->getUri();
    }
}
