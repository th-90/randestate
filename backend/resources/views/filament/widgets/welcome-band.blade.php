<div class="admin-band">
    <p class="admin-welcome-eyebrow">{{ __('admin.band.eyebrow') }}</p>
    <h2 class="admin-band-name">{{ __('admin.band.welcome', ['name' => auth()->user()?->name ?? 'admin']) }}</h2>
    <p class="admin-band-tagline">{{ __('admin.band.tagline') }}</p>
</div>
