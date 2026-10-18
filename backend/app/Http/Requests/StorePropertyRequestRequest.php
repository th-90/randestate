<?php

namespace App\Http\Requests;

use App\Support\DlsCascade;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequestRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'property_type_id' => ['nullable', 'integer', Rule::exists('property_types', 'id')],
            // A buyer may know only the governorate, so every location level is
            // optional — but a deeper code requires its parent (DlsCascade).
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')],
            'dls_district' => ['nullable', 'string', 'max:100'],
            'village_code' => ['nullable', 'integer', 'min:0'],
            'basin_number' => ['nullable', 'integer', 'min:0'],
            // decimal(12,2) holds 10 integer digits. Allowing 11 overflows the
            // column on MySQL: SQLite stores it silently, so tests cannot catch it.
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'min_size' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'max_size' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Reject inverted ranges, which would otherwise persist and silently match
     * nothing for the sales team, and DLS codes that do not belong to the
     * chosen governorate/district.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateRange($validator, 'min_price', 'max_price');
                $this->validateRange($validator, 'min_size', 'max_size');
                DlsCascade::validate($validator, $this->all());
            },
        ];
    }

    private function validateRange(Validator $validator, string $min, string $max): void
    {
        if ($validator->errors()->hasAny([$min, $max])) {
            return;
        }

        $low = $this->input($min);
        $high = $this->input($max);

        if (is_numeric($low) && is_numeric($high) && (float) $low > (float) $high) {
            $validator->errors()->add($max, sprintf(
                __('api.range_inverted'),
                __('validation.attributes.'.$max),
                __('validation.attributes.'.$min),
            ));
        }
    }
}
