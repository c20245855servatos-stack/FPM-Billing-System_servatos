<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Support\InputSanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $patch = [];

        if ($this->has('name')) {
            $patch['name'] = InputSanitizer::text($this->input('name'));
        }

        if ($this->has('email')) {
            $patch['email'] = InputSanitizer::email($this->input('email'));
        }
        if ($this->has('company_name')) {
            $patch['company_name'] = InputSanitizer::text($this->input('company_name'));
        }

        if ($patch) {
            $this->merge($patch);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                'regex:/\pL/u',
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email:rfc,dns',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'company_name' => [
                'sometimes',
                'string',
                'min:2',
                'max:150',
                'regex:/\pL/u',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex'  => 'The name must contain at least one letter.',
            'email.email' => 'Please enter a valid email address.',
            'company_name.regex' => 'The company name must contain at least one letter.',
        ];
    }
}
