<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

/**
 * Site-style greeting band on the dashboard — the blue gradient the public
 * site uses for its CTA band, with inline styles so it does not depend on
 * which utility classes made it into Filament's compiled CSS.
 */
class WelcomeBand extends Widget
{
    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.welcome-band';

    protected static ?int $sort = -3;

    /**
     * Render inline instead of lazy-loading — the band is above the fold
     * and costs one `auth()` read, so the skeleton round-trip is pure loss.
     */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';
}
