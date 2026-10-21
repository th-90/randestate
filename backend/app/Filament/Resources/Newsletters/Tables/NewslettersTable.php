<?php

namespace App\Filament\Resources\Newsletters\Tables;

use App\Models\Newsletter;
use App\Notifications\NewLeadNotification;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class NewslettersTable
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
                TextColumn::make('email')->label(__('admin.columns.email'))->searchable()->copyable()->sortable(),
                TextColumn::make('created_at')->label(__('admin.columns.subscribed'))->dateTime()->sortable(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->actions([
                Action::make('markAsRead')
                    ->label(__('admin.columns.mark_as_read'))
                    ->visible(fn (Newsletter $record): bool => $record->read_at === null)
                    ->action(function (Newsletter $record): void {
                        $record->forceFill(['read_at' => now()])->save();

                        NewLeadNotification::markRefRead(NewLeadNotification::refFor($record));
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
