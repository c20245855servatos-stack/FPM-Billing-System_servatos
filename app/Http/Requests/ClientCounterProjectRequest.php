<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\Project;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class ClientCounterProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');
        $user = $this->user();

        return $user?->isUser()
            && $project instanceof Project
            && Client::where('email', $user->email)
                ->whereKey($project->client_id)
                ->exists();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('client_counter_price')) {
            $this->merge([
                'client_counter_price' => InputSanitizer::currency($this->input('client_counter_price')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'client_counter_price' => [
                'required',
                'numeric',
                'min:0.01',
                'max:9999999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
        ];
    }
}
