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
            ->columns([
                TextColumn::make('name_ar')->label('Name (Arabic)')->searchable()->sortable(),
                TextColumn::make('name_en')->label('Name (English)')->searchable()->sortable(),
                TextColumn::make('governorate.name_ar')->label('Governorate')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('governorate_id')
                    ->label('Governorate')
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
