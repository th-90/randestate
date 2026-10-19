<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Entrustments\EntrustmentResource;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\PropertyRequests\PropertyRequestResource;
use App\Models\Contact;
use App\Models\Entrustment;
use App\Models\Newsletter;
use App\Models\Property;
use App\Models\PropertyRequest;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * One card per lead channel plus the listing counts, so the dashboard
 * answers "what needs attention" without opening a single list page.
 */
class DashboardStats extends StatsOverviewWidget
{
    protected static ?int $sort = -2;

    /** Six cheap counts — eager render beats a skeleton round-trip. */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Every card links to the list behind it, so the dashboard works as a
     * jump board, not just a read-out.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make(__('admin.stats.listings'), Property::query()->count())
                ->description(__('admin.stats.published_count', ['count' => Property::query()->where('is_published', true)->count()]))
                ->descriptionIcon(Heroicon::CheckCircle)
                ->icon(Heroicon::RectangleStack)
                ->url(fn (): string => PropertyResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-primary']),

            Stat::make(__('admin.stats.featured'), Property::query()->where('is_featured', true)->count())
                ->description(__('admin.stats.featured_desc'))
                ->descriptionIcon(Heroicon::Star)
                ->icon(Heroicon::Star)
                ->url(fn (): string => PropertyResource::getUrl('index').'?tableFilters[is_featured][value]=1')
                ->extraAttributes(['class' => 'admin-stat-tint-warning']),

            Stat::make(__('admin.stats.contacts'), Contact::query()->count())
                ->description(__('admin.stats.contacts_desc'))
                ->descriptionIcon(Heroicon::EnvelopeOpen)
                ->icon(Heroicon::EnvelopeOpen)
                ->url(fn (): string => ContactResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-success']),

            Stat::make(__('admin.stats.requests'), PropertyRequest::query()->count())
                ->description(__('admin.stats.requests_desc'))
                ->descriptionIcon(Heroicon::ChatBubbleLeftRight)
                ->icon(Heroicon::ChatBubbleLeftRight)
                ->url(fn (): string => PropertyRequestResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-danger']),

            Stat::make(__('admin.stats.entrustments'), Entrustment::query()->count())
                ->description(__('admin.stats.entrustments_desc'))
                ->descriptionIcon(Heroicon::Key)
                ->icon(Heroicon::Key)
                ->url(fn (): string => EntrustmentResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-primary']),

            Stat::make(__('admin.stats.subscribers'), Newsletter::query()->count())
                ->description(__('admin.stats.subscribers_desc'))
                ->descriptionIcon(Heroicon::Users)
                ->icon(Heroicon::Users)
                ->url(fn (): string => NewsletterResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-success']),
        ];
    }
}
