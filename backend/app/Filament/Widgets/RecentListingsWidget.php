<?php

namespace App\Filament\Widgets;

use App\Models\Property;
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
            ->stackedOnMobile()
            /*
             * `seq` is the listing's chronological position (1..N), computed
             * by a window function rather than stored: deleting a listing
             * closes the gap on the next render, with no renumbering job and
             * no risk of the stored value drifting from reality. `id` is the
             * tiebreak because created_at is not unique across seeded rows.
             *
             * ponytail: MySQL 8+ / SQLite 3.25+ only (both fine here). If a
             * MySQL 5.7 target ever appears, fall back to a stored column
             * maintained on delete.
             */
            ->query(
                Property::query()->selectRaw(
                    'properties.*, ROW_NUMBER() OVER (ORDER BY created_at ASC, id ASC) as seq'
                )
            )
            ->columns([
                /*
                 * The chronological number, not the primary key: the owner
                 * refers to listings as "listing 12", and wants that to mean
                 * the 12th listing, not a database id with gaps in it.
                 */
                TextColumn::make('seq')
                    ->label(__('admin.table.id'))
                    ->sortable()
                    ->extraAttributes(['class' => 'admin-num']),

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
                    ->formatStateUsing(fn (string $state): string => number_format((float) $state).' '.__('admin.units.currency')),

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
