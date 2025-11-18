<?php

namespace App\Http\Requests\Accounting;

use Illuminate\Foundation\Http\FormRequest;

class SapSyncPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sap-sync') ?? false;
    }

    public function rules(): array
    {
        return [
            'date_range' => ['required', 'in:today,yesterday,custom'],
            'custom_start_date' => ['required_if:date_range,custom', 'date'],
            'custom_end_date' => ['required_if:date_range,custom', 'date', 'after_or_equal:custom_start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'custom_start_date.required_if' => 'Please select a start date for custom range.',
            'custom_end_date.required_if' => 'Please select an end date for custom range.',
        ];
    }
}

