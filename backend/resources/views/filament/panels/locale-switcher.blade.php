{{-- EN/AR segment switcher — topbar, after global search (spec §3 of
     audits/2026-10-08-ux-designer-admin-sidebar-spec.md). Links do a full
     round-trip: /admin/locale/{locale} stores the choice, then returns the
     visitor to the page they were on. --}}
@php
    $currentLocale = app()->getLocale();
@endphp

<div class="admin-locale" role="group" aria-label="{{ __('admin.locale.group') }}">
    <a
        class="admin-locale-seg"
        href="{{ url('/admin/locale/en') }}"
        hreflang="en"
        lang="en"
        @if ($currentLocale === 'en') aria-current="true" @endif
    >
        <span lang="en">EN</span>
        <span class="fi-sr-only">&mdash; {{ __('admin.locale.switch_en') }}</span>
    </a>
    <a
        class="admin-locale-seg"
        href="{{ url('/admin/locale/ar') }}"
        hreflang="ar"
        lang="ar"
        @if ($currentLocale === 'ar') aria-current="true" @endif
    >
        <span lang="ar">ع</span>
        <span class="fi-sr-only">&mdash; {{ __('admin.locale.switch_ar') }}</span>
    </a>
</div>
