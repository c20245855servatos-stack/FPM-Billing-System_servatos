<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'milestone_id' => [
                'required',
                'integer',
                'exists:project_milestones,id',
            ],
            'tax_rate' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'milestone_id.required' => 'An invoice must reference a milestone.',
            'milestone_id.exists'   => 'The referenced milestone does not exist.',
            'tax_rate.prohibited'   => 'Invoice tax is determined by the global setting and cannot be supplied directly.',
        ];
    }
}
