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
use App\Models\User;
use App\Notifications\NewLeadNotification;
use App\Support\DlsCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Throwable;

class LeadController extends Controller
{
    public function storeContact(StoreContactRequest $request): JsonResponse
    {
        $lead = Contact::create($request->validated());

        $this->notifyAdmins($lead, 'admin.notifications.new_message', "{$lead->first_name} {$lead->last_name} — {$lead->subject}");

        return response()->json(['message' => __('api.contact_received')], 201);
    }

    /**
     * Idempotent: subscribing an address that is already on the list succeeds
     * without creating a duplicate row.
     */
    public function subscribe(SubscribeNewsletterRequest $request): JsonResponse
    {
        $subscriber = Newsletter::firstOrCreate(['email' => $request->string('email')->toString()]);

        if ($subscriber->wasRecentlyCreated) {
            $this->notifyAdmins($subscriber, 'admin.notifications.new_subscriber', $subscriber->email);
        }

        return response()->json(['message' => __('api.newsletter_subscribed')], 201);
    }

    public function storeEntrustment(StoreEntrustmentRequest $request): JsonResponse
    {
        // Entrusting land is a sale offer only; the value is forced here so it
        // cannot be spoofed through the payload. 'sell' sits on the left of the
        // union so it always wins, even if a service_type rule is ever added.
        $lead = Entrustment::create(['service_type' => 'sell'] + DlsCascade::withNames($request->validated()));

        $this->notifyAdmins($lead, 'admin.notifications.new_land_offer', "{$lead->first_name} {$lead->last_name}");

        return response()->json(['message' => __('api.entrustment_received')], 201);
    }

    public function storePropertyRequest(StorePropertyRequestRequest $request): JsonResponse
    {
        $lead = PropertyRequest::create(DlsCascade::withNames($request->validated()));

        $this->notifyAdmins($lead, 'admin.notifications.new_property_request', "{$lead->first_name} {$lead->last_name}");

        return response()->json(['message' => __('api.property_request_received')], 201);
    }

    /**
     * Best-effort bell notification for every is_admin user. The public lead
     * is already saved when this runs, and a failure here (missing table,
     * storage issue) must never turn a valid submission into a 500 — hence
     * the report-and-swallow.
     */
    private function notifyAdmins(Model $lead, string $title, string $body): void
    {
        try {
            NotificationFacade::send(
                User::query()->where('is_admin', true)->get(),
                new NewLeadNotification($lead, $title, $body),
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
