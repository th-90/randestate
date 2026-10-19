<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Properties\Schemas\PropertyForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    /**
     * The four DLS selects are not columns, so `$record->attributesToArray()`
     * leaves them empty and `->default()` never runs (Filament only applies a
     * default to a field with no state). Rebuild the cascade from the stored
     * columns before the form is filled.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...PropertyForm::prefillDls($this->getRecord())];
    }

    /** The picked DLS row becomes the stored location columns. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PropertyForm::resolveDls($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
