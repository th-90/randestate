<?php

namespace App\Filament\Resources\Entrustments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class EntrustmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(['first_name', 'last_name'])
                    ->getStateUsing(fn (Model $record): string => trim($record->first_name.' '.$record->last_name)),
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                TextColumn::make('phone')->label('Phone')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('governorate.name_ar')->label('Governorate')->placeholder('—'),
                TextColumn::make('dls_district')->label('District')->placeholder('—'),
                TextColumn::make('village')->label('Village')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('basin')->label('Basin')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('plot_number')->label('Plot')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('propertyType.name_ar')->label('Type')->badge()->placeholder('—'),
                TextColumn::make('size')->label('Area (m²)')->placeholder('—'),
                TextColumn::make('service_type')
                    ->label('Service')
                    ->formatStateUsing(fn (string $state): string => $state === 'rent' ? 'Rent' : 'Sell')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'rent' ? 'info' : 'success'),
                TextColumn::make('description')->label('Details')->limit(50)->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Received')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
