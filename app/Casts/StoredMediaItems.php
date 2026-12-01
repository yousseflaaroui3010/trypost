<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Media\StoredMediaUrl;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<array<int, mixed>|null, array<int, mixed>|null>
 */
class StoredMediaItems implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array<int, mixed>|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $items = json_decode((string) $value, true);

        if (! is_array($items)) {
            return null;
        }

        return array_map(fn (mixed $item): mixed => is_array($item) ? StoredMediaUrl::refresh($item) : $item, $items);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value);
    }
}
