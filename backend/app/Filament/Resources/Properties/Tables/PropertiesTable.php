<?php

namespace App\Filament\Resources\Properties\Tables;

use App\Models\Directorate;
use App\Models\Governorate;
use App\Models\PropertyType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PropertiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('images')
                    ->label('Photo')
                    ->disk('public')
                    ->circular(),

                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->limit(25)
                    ->sortable(),

                TextColumn::make('propertyType.name_ar')
                    ->label('Type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Price')
                    ->formatStateUsing(fn (string $state): string => number_format((float) $state).' JOD')
                    ->sortable(),

                TextColumn::make('size')
                    ->label('Area')
                    ->formatStateUsing(fn (int $state): string => number_format($state).' m²')
                    ->sortable(),

                TextColumn::make('governorate.name_ar')
                    ->label('Governorate')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('views_count')
                    ->label('Views')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),

                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Added')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('property_type_id')
                    ->label('Type')
                    ->options(fn () => PropertyType::query()->pluck('name_ar', 'id'))
                    ->relationship('propertyType', 'name_ar'),

                Filter::make('location')
                    ->label('Location')
                    ->form([
                        Select::make('governorate_id')
                            ->label('Governorate')
                            ->options(fn () => Governorate::query()->pluck('name_ar', 'id'))
                            ->native(false),
                        Select::make('directorate_id')
                            ->label('Directorate')
                            ->options(fn () => Directorate::query()->pluck('name_ar', 'id'))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['governorate_id'] ?? null, fn ($q, $id) => $q->where('governorate_id', $id))
                            ->when($data['directorate_id'] ?? null, fn ($q, $id) => $q->where('directorate_id', $id));
                    }),

                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('is_published')->label('Published'),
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
            ->defaultSort('created_at', 'desc');
    }
}
