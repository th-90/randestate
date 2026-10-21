<?php

namespace App\Filament\Resources\Newsletters;

use App\Filament\Concerns\HasUnreadLeadBadge;
use App\Filament\Concerns\TranslatedModelLabels;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Filament\Resources\Newsletters\Tables\NewslettersTable;
use App\Models\Newsletter;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class NewsletterResource extends Resource
{
    use HasUnreadLeadBadge;
    use TranslatedModelLabels;

    protected static ?string $model = Newsletter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 20;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    /** No New button: the create page does not exist and subscribers only arrive from the public forms. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return NewslettersTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListNewsletters::route('/'),
        ];
    }
}
