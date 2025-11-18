<?php

namespace App\Http\Requests\Accounting;

use Illuminate\Foundation\Http\FormRequest;

class SapSyncConfirmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sap-sync') ?? false;
    }

    public function rules(): array
    {
        return [
            'sync_token' => ['required', 'string'],
            'skip_duplicates' => ['nullable', 'boolean'],
            'reject_unbalanced' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'skip_duplicates' => $this->boolean('skip_duplicates', true),
            'reject_unbalanced' => $this->boolean('reject_unbalanced', true),
        ]);
    }
}

