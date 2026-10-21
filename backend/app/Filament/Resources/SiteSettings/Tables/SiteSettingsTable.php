<?php

namespace App\Filament\Resources\SiteSettings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('setting_key')
                    ->label(__('admin.columns.key'))
                    ->searchable()
                    ->sortable()
                    ->badge(),

                TextColumn::make('setting_value')
                    ->label(__('admin.columns.value'))
                    ->limit(60)
                    ->wrap(),

                TextColumn::make('updated_at')->label(__('admin.columns.updated'))->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('setting_key');
    }
}
