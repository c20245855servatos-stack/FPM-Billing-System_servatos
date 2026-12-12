<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status') && is_string($this->input('status'))) {
            $this->merge([
                'status' => strtolower(trim((string) $this->status)),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'tax_rate' => ['prohibited'],
            'status' => [
                'sometimes',
                'string',
                'in:unpaid,partial,paid',
            ],
            'progress_percent' => ['sometimes', 'integer', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'tax_rate.prohibited' => 'Invoice tax is determined by the global setting and cannot be supplied directly.',
            'status.in'      => 'Status must be one of: unpaid, partial, paid.',
        ];
    }
}
