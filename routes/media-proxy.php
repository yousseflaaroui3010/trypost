<?php

declare(strict_types=1);

use App\Http\Controllers\Media\MediaProxyController;
use Illuminate\Support\Facades\Route;

// Serves files from object storage through the app's own domain, so a private
// S3-compatible bucket (Railway Buckets) works with code that calls
// Storage::url(). Enabled by pointing the disk's url at {APP_URL}/media-proxy.
Route::get('/media-proxy/{path}', MediaProxyController::class)
    ->where('path', '.*')
    ->name('media.proxy');
