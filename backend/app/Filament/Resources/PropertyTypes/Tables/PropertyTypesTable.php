<?php

namespace App\Filament\Resources\PropertyTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PropertyTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('name_ar')->label(__('admin.columns.name_ar'))->searchable()->sortable(),
                TextColumn::make('name_en')->label(__('admin.columns.name_en'))->searchable()->sortable(),
                TextColumn::make('properties_count')->label(__('admin.columns.listings'))->counts('properties')->badge(),
                IconColumn::make('is_active')->label(__('admin.columns.active'))->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.columns.active')),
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
