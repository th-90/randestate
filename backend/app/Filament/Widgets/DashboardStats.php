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
 * answers "what needs attention" without opening a single list page. Lead
 * cards show the total and, when there are unseen ones, how many are new.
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
                ->description($this->leadDescription(Contact::class, 'contacts_desc'))
                ->descriptionIcon(Heroicon::EnvelopeOpen)
                ->icon(Heroicon::EnvelopeOpen)
                ->url(fn (): string => ContactResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-success']),

            Stat::make(__('admin.stats.requests'), PropertyRequest::query()->count())
                ->description($this->leadDescription(PropertyRequest::class, 'requests_desc'))
                ->descriptionIcon(Heroicon::ChatBubbleLeftRight)
                ->icon(Heroicon::ChatBubbleLeftRight)
                ->url(fn (): string => PropertyRequestResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-danger']),

            Stat::make(__('admin.stats.entrustments'), Entrustment::query()->count())
                ->description($this->leadDescription(Entrustment::class, 'entrustments_desc'))
                ->descriptionIcon(Heroicon::Key)
                ->icon(Heroicon::Key)
                ->url(fn (): string => EntrustmentResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-primary']),

            Stat::make(__('admin.stats.subscribers'), Newsletter::query()->count())
                ->description($this->leadDescription(Newsletter::class, 'subscribers_desc'))
                ->descriptionIcon(Heroicon::Users)
                ->icon(Heroicon::Users)
                ->url(fn (): string => NewsletterResource::getUrl('index'))
                ->extraAttributes(['class' => 'admin-stat-tint-success']),
        ];
    }

    /**
     * Lead cards read "N new — <channel blurb>" when there are unseen rows,
     * and just the blurb at zero, so a quiet channel stays quiet. "New" is
     * the same `read_at IS NULL` the row action clears — the count the
     * sidebar badge shows, per channel.
     */
    private function leadDescription(string $model, string $descriptionKey): string
    {
        $new = $model::query()->whereNull('read_at')->count();

        if ($new === 0) {
            return __('admin.stats.'.$descriptionKey);
        }

        return __('admin.stats.new_count', ['count' => $new]).' — '.__('admin.stats.'.$descriptionKey);
    }
}
