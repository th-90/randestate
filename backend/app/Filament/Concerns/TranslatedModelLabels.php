<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/**
 * Routes Filament's model, plural-model and navigation labels through
 * lang/{en,ar}/admin.php, because Filament v5's default label pipeline
 * (vendor get_model_label) never applies __() — labels would stay English
 * while the rest of the panel follows the language toggle. Keys are snake
 * class basenames with the Resource suffix stripped (PropertyRequestResource
 * -> property_request / property_requests).
 */
trait TranslatedModelLabels
{
    private static function labelKey(): string
    {
        return Str::snake(Str::beforeLast(class_basename(static::class), 'Resource'));
    }

    public static function getModelLabel(): string
    {
        return __('admin.models.'.static::labelKey());
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.models.'.Str::plural(static::labelKey()));
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav_items.'.static::labelKey());
    }
}
