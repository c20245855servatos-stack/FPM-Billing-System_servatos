<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class AdminCounterProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin()
            && $this->route('project') instanceof Project;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('admin_counter_price')) {
            $this->merge([
                'admin_counter_price' => InputSanitizer::currency($this->input('admin_counter_price')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'admin_counter_price' => [
                'required',
                'numeric',
                'min:0.01',
                'max:9999999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
        ];
    }
}
