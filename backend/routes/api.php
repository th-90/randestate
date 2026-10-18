<?php

use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\SiteSettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API
|--------------------------------------------------------------------------
|
| Read-only catalogue endpoints plus the public lead-capture forms. Admin
| mutations and image uploads are handled by the Filament panel, so they are
| deliberately absent here.
|
*/

Route::get('governorates', [LocationController::class, 'governorates']);
Route::get('directorates', [LocationController::class, 'directorates']);
Route::get('dls/districts', [LocationController::class, 'dlsDistricts']);
Route::get('dls/villages', [LocationController::class, 'dlsVillages']);
Route::get('dls/basins', [LocationController::class, 'dlsBasins']);
Route::get('property-types', [LocationController::class, 'propertyTypes']);
Route::get('site-settings', [SiteSettingController::class, 'index']);
Route::get('filters/meta', [PropertyController::class, 'filterMeta']);

Route::get('properties', [PropertyController::class, 'index']);
Route::get('properties/featured', [PropertyController::class, 'featured']);
Route::get('properties/{property}', [PropertyController::class, 'show'])
    ->where('property', '[a-z0-9\-]+');
Route::post('properties/{property}/view', [PropertyController::class, 'recordView'])
    ->where('property', '[a-z0-9\-]+');

Route::post('contacts', [LeadController::class, 'storeContact'])
    ->middleware('throttle:leads');
Route::post('newsletter', [LeadController::class, 'subscribe'])
    ->middleware('throttle:leads');
Route::post('entrustments', [LeadController::class, 'storeEntrustment'])
    ->middleware('throttle:leads');
Route::post('property-requests', [LeadController::class, 'storePropertyRequest'])
    ->middleware('throttle:leads');
