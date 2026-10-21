<?php

namespace App\Filament\Resources\PropertyRequests;

use App\Filament\Concerns\HasUnreadLeadBadge;
use App\Filament\Concerns\TranslatedModelLabels;
use App\Filament\Resources\PropertyRequests\Pages\ListPropertyRequests;
use App\Filament\Resources\PropertyRequests\Tables\PropertyRequestsTable;
use App\Models\PropertyRequest;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PropertyRequestResource extends Resource
{
    use HasUnreadLeadBadge;
    use TranslatedModelLabels;

    protected static ?string $model = PropertyRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 40;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    /** No New button: the create page does not exist and leads only arrive from the public forms. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return PropertyRequestsTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPropertyRequests::route('/'),
        ];
    }
}
