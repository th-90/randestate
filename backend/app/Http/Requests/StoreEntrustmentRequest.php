<?php

namespace App\Http\Requests;

use App\Support\DlsCascade;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEntrustmentRequest extends FormRequest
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
            // Listing land for sale is the only flow; service_type is not a
            // client input and is forced server-side in LeadController.
            'governorate_id' => ['required', 'integer', Rule::exists('governorates', 'id')],
            'dls_district' => ['required', 'string', 'max:100'],
            'village_code' => ['nullable', 'integer', 'min:0'],
            'basin_number' => ['nullable', 'integer', 'min:0'],
            'plot_number' => ['nullable', 'string', 'max:20'],
            'size' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * Reject DLS codes that do not belong to the chosen governorate/district.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                DlsCascade::validate($validator, $this->all());
            },
        ];
    }
}
