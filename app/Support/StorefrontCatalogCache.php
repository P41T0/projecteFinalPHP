<?php

namespace App\Support;

use App\Models\Section;
use Illuminate\Support\Facades\Cache;

final class StorefrontCatalogCache
{
    private const string KEY = 'storefront.home_catalog.v2';

    private const int TTL_SECONDS = 60;

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function get(): array
    {
        return Cache::remember(
            self::KEY,
            now()->addSeconds(self::TTL_SECONDS),
            static fn (): array => Section::query()
                ->where('is_visible', true)
                ->with(['products' => fn ($query) => $query->where('is_visible', true)])
                ->get()
                ->map(static fn (Section $section): array => $section->toArray())
                ->all(),
        );
    }

    public static function invalidate(): void
    {
        Cache::forget(self::KEY);
    }
}
