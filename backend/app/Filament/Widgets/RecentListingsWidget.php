<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Latest listings, newest first — the dashboard's "what did I just post"
 * view. Read-only: editing happens on the properties list, so the rows
 * carry no actions and every column is sortable like the main table.
 */
class RecentListingsWidget extends TableWidget
{
    protected static ?int $sort = -1;

    /** One page of listings — eager render so the dashboard paints complete. */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Property::query())
            ->columns([
                ImageColumn::make('images')
                    ->label(__('admin.table.photo'))
                    ->disk('public')
                    ->circular(),

                TextColumn::make('title')
                    ->label(__('admin.table.title'))
                    ->limit(40)
                    ->sortable(),

                TextColumn::make('propertyType.name_ar')
                    ->label(__('admin.table.type'))
                    ->badge()
                    ->sortable(),

                TextColumn::make('governorate.name_ar')
                    ->label(__('admin.table.governorate'))
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('price')
                    ->label(__('admin.table.price'))
                    ->sortable()
                    ->extraAttributes(['class' => 'admin-num'])
                    ->formatStateUsing(fn (string $state): string => number_format((float) $state).' JOD'),

                TextColumn::make('is_published')
                    ->label(__('admin.table.status'))
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('admin.table.published') : __('admin.table.draft'))
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),

                TextColumn::make('views_count')
                    ->label(__('admin.table.views'))
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('admin.table.recent');
    }
}
