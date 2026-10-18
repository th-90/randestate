<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * Admin language toggle: stores the choice and returns the visitor to the
 * page they came from (same host only — never an open redirect). The locale
 * is applied on the next request by SetSessionLocale, which is registered
 * both in the web group and in the Filament panel middleware stack.
 */
Route::get('/admin/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 404);

    session()->put('locale', $locale);
    app()->setLocale($locale);

    $referer = request()->header('referer');
    $backTo = ($referer !== null && parse_url($referer, PHP_URL_HOST) === request()->getHost())
        ? $referer
        : url('/admin');

    return redirect()->to($backTo);
})->name('admin.locale');
