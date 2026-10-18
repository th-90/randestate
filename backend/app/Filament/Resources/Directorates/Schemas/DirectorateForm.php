<?php

namespace App\Filament\Resources\Directorates\Schemas;

use App\Models\Governorate;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DirectorateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('governorate_id')
                    ->label('Governorate')
                    ->options(fn () => Governorate::query()->orderBy('name_ar')->pluck('name_ar', 'id'))
                    ->required()
                    ->searchable()
                    ->native(false),

                TextInput::make('name_ar')
                    ->label('Name (Arabic)')
                    ->required()
                    ->maxLength(100),

                TextInput::make('name_en')
                    ->label('Name (English)')
                    ->maxLength(100),
            ]);
    }
}
