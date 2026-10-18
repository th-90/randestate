<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\StoreEntrustmentRequest;
use App\Http\Requests\StorePropertyRequestRequest;
use App\Http\Requests\SubscribeNewsletterRequest;
use App\Models\Contact;
use App\Models\Entrustment;
use App\Models\Newsletter;
use App\Models\PropertyRequest;
use App\Support\DlsCascade;
use Illuminate\Http\JsonResponse;

class LeadController extends Controller
{
    public function storeContact(StoreContactRequest $request): JsonResponse
    {
        Contact::create($request->validated());

        return response()->json(['message' => __('api.contact_received')], 201);
    }

    /**
     * Idempotent: subscribing an address that is already on the list succeeds
     * without creating a duplicate row.
     */
    public function subscribe(SubscribeNewsletterRequest $request): JsonResponse
    {
        Newsletter::firstOrCreate(['email' => $request->string('email')->toString()]);

        return response()->json(['message' => __('api.newsletter_subscribed')], 201);
    }

    public function storeEntrustment(StoreEntrustmentRequest $request): JsonResponse
    {
        // Entrusting land is a sale offer only; the value is forced here so it
        // cannot be spoofed through the payload. 'sell' sits on the left of the
        // union so it always wins, even if a service_type rule is ever added.
        Entrustment::create(['service_type' => 'sell'] + DlsCascade::withNames($request->validated()));

        return response()->json(['message' => __('api.entrustment_received')], 201);
    }

    public function storePropertyRequest(StorePropertyRequestRequest $request): JsonResponse
    {
        PropertyRequest::create(DlsCascade::withNames($request->validated()));

        return response()->json(['message' => __('api.property_request_received')], 201);
    }
}
