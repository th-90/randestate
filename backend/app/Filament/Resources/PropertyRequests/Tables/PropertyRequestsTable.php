<?php

namespace App\Filament\Resources\PropertyRequests\Tables;

use App\Models\PropertyRequest;
use App\Notifications\NewLeadNotification;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PropertyRequestsTable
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
                TextColumn::make('governorate.name_ar')->label(__('admin.columns.governorate'))->placeholder('Any'),
                TextColumn::make('dls_district')->label(__('admin.columns.district'))->placeholder('Any'),
                TextColumn::make('village')->label(__('admin.columns.village'))->placeholder('Any')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('basin')->label(__('admin.columns.basin'))->placeholder('Any')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('propertyType.name_ar')->label(__('admin.columns.type'))->badge()->placeholder('Any'),
                TextColumn::make('min_price')->label(__('admin.columns.price_from'))
                    ->formatStateUsing(fn (?string $state): string => $state ? number_format((float) $state).' JOD' : '—'),
                TextColumn::make('max_price')->label(__('admin.columns.price_to'))
                    ->formatStateUsing(fn (?string $state): string => $state ? number_format((float) $state).' JOD' : '—'),
                TextColumn::make('min_size')->label(__('admin.columns.area_from'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('max_size')->label(__('admin.columns.area_to'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('message')->label(__('admin.columns.message'))->limit(50)->wrap()->toggleable(isToggledHiddenByDefault: true),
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
                    ->visible(fn (PropertyRequest $record): bool => $record->read_at === null)
                    ->action(function (PropertyRequest $record): void {
                        $record->forceFill(['read_at' => now()])->save();

                        NewLeadNotification::markRefRead(NewLeadNotification::refFor($record));
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
