<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isUser()
            && Client::where('email', $user->email)->exists();
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user?->isUser()) {
            $this->merge([
                'client_id' => Client::where('email', $user->email)->value('id'),
            ]);
        }

        if ($this->has('name')) {
            $this->merge([
                'name' => InputSanitizer::text($this->input('name')),
            ]);
        }

        if ($this->has('price')) {
            $this->merge(['price' => InputSanitizer::currency($this->input('price'))]);
        }

        if ($this->has('description')) {
            $this->merge([
                'description' => InputSanitizer::text($this->input('description')),
            ]);
        }

        if ($this->has('deadline')) {
            $deadline = $this->input('deadline');
            $this->merge([
                'deadline' => is_string($deadline) ? trim($deadline) : $deadline,
            ]);
        }

        if ($this->has('default_tax_rate')) {
            $this->merge([
                'default_tax_rate' => InputSanitizer::percentage($this->input('default_tax_rate')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'client_id' => [
                'required',
                'integer',
                'exists:clients,id',
            ],
            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
                'regex:/\pL/u',
                Rule::unique('projects', 'name')
                    ->where(fn ($q) => $q->where('client_id', $this->input('client_id'))),
            ],
            'price'            => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'deadline'         => [
                'required',
                'date',
                'after_or_equal:today',
                'before_or_equal:'.now()->addYears(2)->toDateString(),
            ],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'A client is required.',
            'client_id.exists'   => 'The selected client does not exist.',
            'name.required'      => 'A project name is required.',
            'name.min'           => 'The project name must be at least 2 characters.',
            'name.regex'         => 'The project name must contain at least one letter.',
            'name.unique'        => 'This client already has a project with that name.',
            'deadline.after_or_equal' => 'The project deadline cannot be in the past.',
            'deadline.before_or_equal' => 'The project deadline cannot be more than 2 years from today.',
        ];
    }
}
