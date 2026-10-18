<?php

namespace App\Filament\Resources\Entrustments\Pages;

use App\Filament\Resources\Entrustments\EntrustmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEntrustments extends ListRecords
{
    protected static string $resource = EntrustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
