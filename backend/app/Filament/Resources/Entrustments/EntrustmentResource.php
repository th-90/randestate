<?php

namespace App\Filament\Resources\Entrustments;

use App\Filament\Concerns\TranslatedModelLabels;
use App\Filament\Resources\Entrustments\Pages\ListEntrustments;
use App\Filament\Resources\Entrustments\Tables\EntrustmentsTable;
use App\Models\Entrustment;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EntrustmentResource extends Resource
{
    use TranslatedModelLabels;

    protected static ?string $model = Entrustment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 30;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    public static function table(Table $table): Table
    {
        return EntrustmentsTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEntrustments::route('/'),
        ];
    }
}
