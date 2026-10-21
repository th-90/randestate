<?php

namespace App\Filament\Resources\Contacts\Tables;

use App\Models\Contact;
use App\Notifications\NewLeadNotification;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            /*
             * Unread rows get the inbox treatment: a tinted row plus a
             * leading accent bar, so a new lead stands out at a glance
             * without reading the actions column. Cleared by "Mark as read".
             */
            ->recordClasses(fn (Model $record): array => $record->read_at === null ? ['admin-row-unread'] : [])
            ->columns([
                TextColumn::make('full_name')
                    ->label(__('admin.columns.name'))
                    ->searchable(['first_name', 'last_name'])
                    ->getStateUsing(fn (Model $record): string => trim($record->first_name.' '.$record->last_name)),
                TextColumn::make('email')->label(__('admin.columns.email'))->searchable()->copyable(),
                TextColumn::make('phone')->label(__('admin.columns.phone'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('subject')->label(__('admin.columns.subject'))->limit(40)->searchable(),
                TextColumn::make('message')->label(__('admin.columns.message'))->limit(60)->wrap()->tooltip(fn ($record) => $record->message),
                TextColumn::make('created_at')->label(__('admin.columns.received'))->dateTime()->sortable(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->actions([
                Action::make('markAsRead')
                    ->label(__('admin.columns.mark_as_read'))
                    ->visible(fn (Contact $record): bool => $record->read_at === null)
                    ->action(function (Contact $record): void {
                        $record->forceFill(['read_at' => now()])->save();

                        NewLeadNotification::markRefRead(NewLeadNotification::refFor($record));
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
