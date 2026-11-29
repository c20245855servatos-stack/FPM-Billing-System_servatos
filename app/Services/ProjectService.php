<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Support\InputSanitizer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    public function createProject(array $data): Project
    {
        return DB::transaction(function () use ($data) {
            $data = $this->validateProjectData($data, creating: true);

            return Project::create($this->projectAttributes($data));
        });
    }

    public function updateProject(Project $project, array $data): Project
    {
        return DB::transaction(function () use ($project, $data) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            $data = $this->validateProjectData($data, $project);
            $milestones = $project->milestones()
                ->with('invoice')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $milestoneCount = array_key_exists('milestones_count', $data)
                ? (int) $data['milestones_count']
                : $milestones->count();
            $totalCents = (int) round((float) ($data['price'] ?? $project->price) * 100);
            $planChanged = $milestoneCount !== $milestones->count()
                || $totalCents !== (int) round((float) $project->price * 100);
            $milestoneTitles = $data['milestone_titles'] ?? null;
            $titlesChanged = false;
            if (is_array($milestoneTitles)) {
                foreach ($milestones as $index => $milestone) {
                    if (($milestoneTitles[$index] ?? $milestone->title) !== $milestone->title) {
                        $titlesChanged = true;
                        break;
                    }
                }
            }
            $lockedMilestones = $milestones->filter(
                fn (ProjectMilestone $milestone) => $milestone->status !== 'pending' || $milestone->invoice !== null
            );

            if ($planChanged && $lockedMilestones->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'milestones_count' => 'The milestone count and project total cannot change after a milestone is invoiced or paid.',
                ]);
            }

            if ($titlesChanged && $lockedMilestones->isNotEmpty()) {
                foreach ($milestones as $index => $milestone) {
                    if (
                        ($milestone->status !== 'pending' || $milestone->invoice !== null)
                        && ($milestoneTitles[$index] ?? $milestone->title) !== $milestone->title
                    ) {
                        throw ValidationException::withMessages([
                            "milestone_titles.{$index}" => 'A milestone name cannot change after it is invoiced or paid.',
                        ]);
                    }
                }
            }

            if ($milestoneCount > 0 && $totalCents < $milestoneCount) {
                throw ValidationException::withMessages([
                    'milestones_count' => 'The project total must provide at least 0.01 for each milestone.',
                ]);
            }

            $project->update($this->projectAttributes($data));

            if ($planChanged || $titlesChanged) {
                $this->syncMilestones($project, $milestones, $milestoneCount, $totalCents, $milestoneTitles, $planChanged);
            }

            return $project->fresh();
        });
    }

    private function syncMilestones(
        Project $project,
        EloquentCollection $milestones,
        int $count,
        int $totalCents,
        ?array $titles,
        bool $rebalanceAmounts,
    ): void
    {
        if ($milestones->count() > $count) {
            $milestones->slice($count)->each(fn (ProjectMilestone $milestone) => $milestone->delete());
            $milestones = $milestones->take($count)->values();
        }

        while ($milestones->count() < $count) {
            $index = $milestones->count();
            $milestones->push($project->milestones()->create([
                'title' => $titles[$index] ?? 'Milestone '.($index + 1),
                'amount' => '0.00',
                'due_date' => today()->addMonthsNoOverflow($index + 1)->toDateString(),
                'status' => 'pending',
            ]));
        }

        if ($count === 0) {
            return;
        }

        $baseAmount = $count > 0 ? intdiv($totalCents, $count) : 0;
        $remainder = $count > 0 ? $totalCents % $count : 0;

        foreach ($milestones->values() as $index => $milestone) {
            $updates = [];

            if (is_array($titles) && isset($titles[$index])) {
                $updates['title'] = trim(strip_tags((string) $titles[$index]));
            }

            if ($rebalanceAmounts) {
                $amountCents = $baseAmount + ($index < $remainder ? 1 : 0);
                $updates['amount'] = number_format($amountCents / 100, 2, '.', '');
            }

            if ($updates) {
                $milestone->update($updates);
            }
        }
    }

    private function validateProjectData(array $data, ?Project $project = null, bool $creating = false): array
    {
        $data = $this->sanitizeProjectInput($data);
        $clientId = $data['client_id'] ?? $project?->client_id;
        if (! is_string($clientId) && ! is_int($clientId) && ! is_float($clientId)) {
            $clientId = $project?->client_id;
        }
        $milestoneCount = (int) ($data['milestones_count'] ?? $project?->milestones()->count() ?? 0);

        $nameRules = [
            $creating ? 'required' : 'sometimes',
            'string',
            'min:2',
            'max:150',
            'regex:/\pL/u',
        ];
        $uniqueName = Rule::unique('projects', 'name')
            ->where(fn ($query) => $query->where('client_id', $clientId));
        if ($project) {
            $uniqueName->ignore($project->id);
        }

        $rules = [
            'client_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:clients,id'],
            'name' => [...$nameRules, $uniqueName],
            'price' => [
                $creating ? 'required' : 'sometimes',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'deadline' => $creating
                ? ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addYears(2)->toDateString()]
                : ['sometimes', 'nullable', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addYears(2)->toDateString()],
            'default_tax_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1'],
        ];

        if (! $creating) {
            $rules['milestones_count'] = ['sometimes', 'integer', 'min:0', 'max:100'];
            $rules['milestone_titles'] = [
                array_key_exists('milestones_count', $data) ? 'present' : 'sometimes',
                'array',
                'size:'.$milestoneCount,
            ];
            $rules['milestone_titles.*'] = ['required', 'string', 'min:2', 'max:150', 'regex:/\pL/u'];
        }

        $validated = Validator::make($data, $rules)->validate();

        if (isset($validated['client_id'])) {
            $validated['client_id'] = (int) $validated['client_id'];
        }
        if (isset($validated['price'])) {
            $validated['price'] = round((float) $validated['price'], 2);
        }
        if (isset($validated['default_tax_rate'])) {
            $validated['default_tax_rate'] = round((float) $validated['default_tax_rate'], 4);
        }

        return $validated;
    }

    private function sanitizeProjectInput(array $data): array
    {
        foreach (['name', 'description'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim(strip_tags($data[$field]));
            }
        }
        if (isset($data['deadline']) && is_string($data['deadline'])) {
            $deadline = trim(strip_tags($data['deadline']));
            $data['deadline'] = $deadline !== '' ? $deadline : null;
        }
        if (isset($data['price']) && is_string($data['price'])) {
            $data['price'] = InputSanitizer::currency($data['price']);
        }
        if (array_key_exists('default_tax_rate', $data)) {
            $data['default_tax_rate'] = InputSanitizer::percentage($data['default_tax_rate']);
        }
        if (isset($data['milestone_titles']) && is_array($data['milestone_titles'])) {
            $data['milestone_titles'] = array_values(array_map(
                fn ($title) => is_string($title) ? trim(strip_tags($title)) : $title,
                $data['milestone_titles'],
            ));
        }

        return $data;
    }

    private function projectAttributes(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'client_id',
            'name',
            'price',
            'default_tax_rate',
            'description',
            'deadline',
        ]));
    }
}
