<?php

namespace App\Filament\Resources\Contacts\Tables;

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
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(['first_name', 'last_name'])
                    ->getStateUsing(fn (Model $record): string => trim($record->first_name.' '.$record->last_name)),
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                TextColumn::make('phone')->label('Phone')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('subject')->label('Subject')->limit(40)->searchable(),
                TextColumn::make('message')->label('Message')->limit(60)->wrap()->tooltip(fn ($record) => $record->message),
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
