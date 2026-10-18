<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class SiteSettingController extends Controller
{
    /**
     * Keys safe to publish. Anything not listed here stays private — a setting
     * added later for an internal purpose is not exposed by default.
     *
     * @var list<string>
     */
    private const PUBLIC_KEYS = [
        'footer_tagline',
        'company_name',
        'contact_phone',
        'contact_phone2',
        'contact_email',
        'contact_address',
    ];

    public function index(): JsonResponse
    {
        $settings = SiteSetting::query()
            ->whereIn('setting_key', self::PUBLIC_KEYS)
            ->pluck('setting_value', 'setting_key');

        return response()->json($settings);
    }
}
