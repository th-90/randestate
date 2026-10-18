<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeNewsletterRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'max:255',
                // Deliberately no unique() rule: re-subscribing is a no-op
                // rather than an error, handled via firstOrCreate() in the
                // controller so the endpoint stays idempotent for users who
                // click the footer link twice.
            ],
        ];
    }
}
