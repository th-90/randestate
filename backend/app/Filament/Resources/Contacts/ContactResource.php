<?php

namespace App\Filament\Resources\Contacts;

use App\Filament\Concerns\HasUnreadLeadBadge;
use App\Filament\Concerns\TranslatedModelLabels;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Filament\Resources\Contacts\Tables\ContactsTable;
use App\Models\Contact;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ContactResource extends Resource
{
    use HasUnreadLeadBadge;
    use TranslatedModelLabels;

    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 10;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    /** No New button: the create page does not exist and leads only arrive from the public forms. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return ContactsTable::configure($table);
    }

    /**
     * Leads originate from the public site, so the panel is read-only apart
     * from deletion.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListContacts::route('/'),
        ];
    }
}
