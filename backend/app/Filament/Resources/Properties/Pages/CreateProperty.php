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
}
