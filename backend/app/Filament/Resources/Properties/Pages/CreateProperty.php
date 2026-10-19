<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Properties\Schemas\PropertyForm;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    /** The picked DLS row becomes the stored location columns. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return PropertyForm::resolveDls($data);
    }

    /**
     * After a successful create, come back to an empty form — a fresh
     * listing, not the previous one's data still sitting in the fields.
     */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('create');
    }
}
