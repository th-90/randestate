<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Latest listings, newest first — the dashboard's "what did I just post"
 * view, with a one-click jump into the edit form.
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
                    ->limit(40),

                TextColumn::make('propertyType.name_ar')
                    ->label(__('admin.table.type'))
                    ->badge(),

                TextColumn::make('governorate.name_ar')
                    ->label(__('admin.table.governorate'))
                    ->placeholder('—'),

                TextColumn::make('price')
                    ->label(__('admin.table.price'))
                    ->extraAttributes(['class' => 'admin-num'])
                    ->formatStateUsing(fn (string $state): string => number_format((float) $state).' JOD'),

                TextColumn::make('is_published')
                    ->label(__('admin.table.status'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('admin.table.published') : __('admin.table.draft'))
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),

                TextColumn::make('views_count')
                    ->label(__('admin.table.views'))
                    ->numeric(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('admin.table.recent');
    }
}
