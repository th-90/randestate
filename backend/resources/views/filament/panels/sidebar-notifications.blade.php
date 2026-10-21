{{--
    The notification bell, rendered at the top of the sidebar nav (above
    Dashboard) instead of in the sidebar footer.

    Filament only offers the footer position, so this renders the same Livewire
    component at SIDEBAR_NAV_START and the footer instance is hidden in
    admin-chrome.blade.php. Both instances would otherwise be live at once and
    the panel would open twice.

    `lazy` matches the panel's own setting so the component behaves identically
    to the one it replaces.
--}}
@livewire(filament()->getDatabaseNotificationsLivewireComponent(), [
    'lazy' => filament()->hasLazyLoadedDatabaseNotifications(),
])
