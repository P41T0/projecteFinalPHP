<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

final class LocalizedCatalogText
{
    /**
     * @param  array<string, mixed>|Model  $entity
     */
    public static function name(array|Model $entity): string
    {
        return self::localized($entity, 'name');
    }

    /**
     * @param  array<string, mixed>|Model  $entity
     */
    public static function description(array|Model $entity): string
    {
        return self::localized($entity, 'description');
    }

    /**
     * @param  array<string, mixed>|Model  $entity
     */
    private static function localized(array|Model $entity, string $field): string
    {
        $locale = app()->getLocale();
        $fallbackLocales = [$locale, 'en', 'es', 'ca'];

        foreach (array_unique($fallbackLocales) as $candidate) {
            $column = "{$field}_{$candidate}";
            $value = is_array($entity) ? ($entity[$column] ?? null) : $entity->getAttribute($column);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '';
    }
}
