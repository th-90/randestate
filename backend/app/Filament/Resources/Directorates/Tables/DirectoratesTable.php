<?php

namespace App\Filament\Resources\Directorates\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DirectoratesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('name_ar')->label(__('admin.columns.name_ar'))->searchable()->sortable(),
                TextColumn::make('name_en')->label(__('admin.columns.name_en'))->searchable()->sortable(),
                TextColumn::make('governorate.name_ar')->label(__('admin.columns.governorate'))->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('governorate_id')
                    ->label(__('admin.columns.governorate'))
                    ->relationship('governorate', 'name_ar'),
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
            ->defaultSort('name_ar');
    }
}
