<?php

namespace App\Filament\Resources\PropertyRequests\Tables;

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
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(['first_name', 'last_name'])
                    ->getStateUsing(fn (Model $record): string => trim($record->first_name.' '.$record->last_name)),
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                TextColumn::make('phone')->label('Phone')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('governorate.name_ar')->label('Governorate')->placeholder('Any'),
                TextColumn::make('dls_district')->label('District')->placeholder('Any'),
                TextColumn::make('village')->label('Village')->placeholder('Any')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('basin')->label('Basin')->placeholder('Any')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('propertyType.name_ar')->label('Type')->badge()->placeholder('Any'),
                TextColumn::make('min_price')->label('Price from')
                    ->formatStateUsing(fn (?string $state): string => $state ? number_format((float) $state).' JOD' : '—'),
                TextColumn::make('max_price')->label('Price to')
                    ->formatStateUsing(fn (?string $state): string => $state ? number_format((float) $state).' JOD' : '—'),
                TextColumn::make('min_size')->label('Area from')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('max_size')->label('Area to')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('message')->label('Message')->limit(50)->wrap()->toggleable(isToggledHiddenByDefault: true),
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
