<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaxSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tax_percent') && is_string($this->input('tax_percent'))) {
            $this->merge([
                'tax_percent' => trim(strip_tags($this->input('tax_percent'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'tax_percent' => ['required', 'numeric', 'gt:0', 'max:100', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'tax_percent.gt' => 'The tax rate must be greater than 0%.',
            'tax_percent.max' => 'The tax rate cannot exceed 100%.',
        ];
    }
}
