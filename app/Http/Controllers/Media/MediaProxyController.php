<?php

declare(strict_types=1);

namespace App\Http\Controllers\Media;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaProxyController
{
    public function __invoke(string $path): Response
    {
        $disk = Storage::disk();

        abort_if(str_contains($path, '..') || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
