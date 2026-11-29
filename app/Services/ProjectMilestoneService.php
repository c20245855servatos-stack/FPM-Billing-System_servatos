<?php

namespace App\Services;

use App\Models\ProjectMilestone;
use App\Support\InputSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProjectMilestoneService
{
    public function createMilestone(array $data): ProjectMilestone
    {
        return DB::transaction(function () use ($data) {
            $data = $this->validateMilestoneData($data, creating: true);
            $data['status'] = 'pending';

            return ProjectMilestone::create($data);
        });
    }

    public function updateMilestone(ProjectMilestone $milestone, array $data): ProjectMilestone
    {
        return DB::transaction(function () use ($milestone, $data) {
            $milestone->update($this->validateMilestoneData($data));

            return $milestone->fresh(['project', 'invoice']);
        });
    }

    private function validateMilestoneData(array $data, bool $creating = false): array
    {
        $data = $this->sanitizeMilestoneInput($data);

        $rules = [
            'project_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:projects,id'],
            'title' => [
                $creating ? 'required' : 'sometimes',
                'string',
                'min:2',
                'max:150',
                'regex:/\pL/u',
            ],
            'amount' => [
                $creating ? 'required' : 'sometimes',
                'numeric',
                'min:0.01',
                'max:9999999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'due_date' => $creating
                ? ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:today']
                : ['sometimes', 'date', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'string', 'in:pending,invoiced,paid'],
        ];

        $validated = Validator::make($data, $rules)->validate();

        if (isset($validated['project_id'])) {
            $validated['project_id'] = (int) $validated['project_id'];
        }
        if (isset($validated['amount'])) {
            $validated['amount'] = $this->formatCurrency((float) $validated['amount']);
        }

        return $validated;
    }

    private function sanitizeMilestoneInput(array $data): array
    {
        foreach (['title', 'due_date'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim(strip_tags($data[$field]));
            }
        }
        if (isset($data['amount']) && is_string($data['amount'])) {
            $data['amount'] = InputSanitizer::currency($data['amount']);
        }
        if (isset($data['status']) && is_string($data['status'])) {
            $data['status'] = strtolower(trim(strip_tags($data['status'])));
        }

        return $data;
    }

    private function formatCurrency(float $value): float
    {
        return round($value, 2);
    }
}
