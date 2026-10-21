<?php

namespace App\Filament\Resources\Properties\Tables;

use App\Models\Directorate;
use App\Models\Governorate;
use App\Models\PropertyType;
use App\Support\ImageUpload;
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
            ->stackedOnMobile()
            ->columns([
                /*
                 * Main display photo only — `image` is the cover, and
                 * `image_url` falls back to the first gallery image so a
                 * listing never renders without a thumbnail. `images` (the
                 * gallery array) would render every photo in the cell.
                 *
                 * No ->disk(): image_url is already a public URL, and
                 * ImageColumn only passes a value through untouched when it
                 * is a full URL — a root-relative path would be resolved
                 * against the disk, fail exists(), and render src="".
                 *
                 * admin_image_url is null when the file cannot be served from
                 * this origin (the demo fixtures are frontend assets), so the
                 * placeholder shows instead of a broken-image icon.
                 */
                ImageColumn::make('admin_image_url')
                    ->label(__('admin.columns.photo'))
                    ->circular()
                    ->defaultImageUrl(ImageUpload::placeholderDataUri()),

                TextColumn::make('title')
                    ->label(__('admin.columns.title'))
                    ->searchable()
                    ->limit(25)
                    ->sortable(),

                TextColumn::make('propertyType.name_ar')
                    ->label(__('admin.columns.type'))
                    ->badge()
                    ->sortable(),

                TextColumn::make('price')
                    ->label(__('admin.columns.price'))
                    ->formatStateUsing(fn (string $state): string => number_format((float) $state).' '.__('admin.units.currency'))
                    ->sortable(),

                TextColumn::make('size')
                    ->label(__('admin.columns.area'))
                    ->formatStateUsing(fn (int $state): string => number_format($state).' '.__('admin.units.area'))
                    ->sortable(),

                TextColumn::make('governorate.name_ar')
                    ->label(__('admin.columns.governorate'))
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('views_count')
                    ->label(__('admin.columns.views'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_featured')
                    ->label(__('admin.columns.featured'))
                    ->boolean(),

                IconColumn::make('is_published')
                    ->label(__('admin.columns.published'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label(__('admin.columns.added'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('property_type_id')
                    ->label(__('admin.columns.type'))
                    ->options(fn () => PropertyType::query()->pluck('name_ar', 'id'))
                    ->relationship('propertyType', 'name_ar'),

                Filter::make('location')
                    ->label(__('admin.columns.location'))
                    ->form([
                        Select::make('governorate_id')
                            ->label(__('admin.columns.governorate'))
                            ->options(fn () => Governorate::query()->pluck('name_ar', 'id'))
                            ->native(false),
                        Select::make('directorate_id')
                            ->label(__('admin.columns.directorate'))
                            ->options(fn () => Directorate::query()->pluck('name_ar', 'id'))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['governorate_id'] ?? null, fn ($q, $id) => $q->where('governorate_id', $id))
                            ->when($data['directorate_id'] ?? null, fn ($q, $id) => $q->where('directorate_id', $id));
                    }),

                TernaryFilter::make('is_featured')->label(__('admin.columns.featured')),
                TernaryFilter::make('is_published')->label(__('admin.columns.published')),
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
