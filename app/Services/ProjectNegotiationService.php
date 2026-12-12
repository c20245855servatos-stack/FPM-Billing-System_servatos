<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectNegotiationService
{
    public function updateApproval(Project $project, string $status): void
    {
        DB::transaction(function () use ($project, $status): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);

            if ($status === 'accepted' && $lockedProject->approval_status !== 'pending') {
                abort(403, 'Only a pending proposal can be accepted directly.');
            }

            $canReject = $lockedProject->approval_status === 'pending'
                || (
                    $lockedProject->approval_status === 'countered'
                    && $lockedProject->last_counter_by === 'client'
                );

            if ($status === 'rejected' && ! $canReject) {
                abort(403, 'It is not the admin turn to reject this proposal.');
            }

            $updates = ['approval_status' => $status];
            if ($status === 'accepted') {
                $updates['approved_at'] = now();
            }

            $lockedProject->update($updates);
        });
    }

    public function counterByAdmin(Project $project, float $price): void
    {
        DB::transaction(function () use ($project, $price): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $canCounter = $lockedProject->approval_status === 'pending'
                || (
                    $lockedProject->approval_status === 'countered'
                    && $lockedProject->last_counter_by === 'client'
                );

            if (! $canCounter) {
                abort(403, 'It is not the admin turn to counter.');
            }

            $lockedProject->update([
                'admin_counter_price' => $price,
                'client_counter_price' => null,
                'last_counter_by' => 'admin',
                'approval_status' => 'countered',
            ]);
        });
    }

    public function counterByClient(Project $project, User $user, float $price): void
    {
        DB::transaction(function () use ($project, $user, $price): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject, $user);
            // Null identifies legacy admin offers created before last_counter_by was added.
            $canCounter = $lockedProject->approval_status === 'countered'
                && in_array($lockedProject->last_counter_by, ['admin', null], true);

            if (! $canCounter) {
                abort(403, 'It is not your turn to counter.');
            }

            $lockedProject->update([
                'client_counter_price' => $price,
                'last_counter_by' => 'client',
                'approval_status' => 'countered',
            ]);
        });
    }

    public function agreeToAdminCounter(Project $project, User $user): void
    {
        DB::transaction(function () use ($project, $user): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject, $user);

            if (
                $lockedProject->approval_status !== 'countered'
                || ! in_array($lockedProject->last_counter_by, ['admin', null], true)
            ) {
                abort(403, 'There is no admin counter offer to accept.');
            }

            $approvedAt = now();
            $lockedProject->update([
                'price' => $lockedProject->admin_counter_price ?? $lockedProject->price,
                'approval_status' => 'accepted',
                'client_agreed_at' => $approvedAt,
                'approved_at' => $approvedAt,
            ]);
        });
    }

    public function agreeToClientCounter(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $canAgree = $lockedProject->approval_status === 'countered'
                && $lockedProject->last_counter_by === 'client'
                && $lockedProject->client_counter_price !== null;

            if (! $canAgree) {
                abort(403, 'No client counter to accept.');
            }

            $approvedAt = now();
            $lockedProject->update([
                'price' => $lockedProject->client_counter_price,
                'approval_status' => 'accepted',
                'client_agreed_at' => $approvedAt,
                'approved_at' => $approvedAt,
            ]);
        });
    }

    public function rejectByClient(Project $project, User $user): void
    {
        DB::transaction(function () use ($project, $user): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject, $user);

            if (! in_array($lockedProject->approval_status, ['pending', 'countered'])) {
                abort(403);
            }

            $lockedProject->update(['approval_status' => 'rejected']);
        });
    }

    public function cancelByClient(Project $project, User $user): void
    {
        DB::transaction(function () use ($project, $user): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject, $user);

            if (! $this->canClientCancel($lockedProject)) {
                abort(403, 'Projects can only be cancelled within 7 days after approval.');
            }

            $lockedProject->update([
                'approval_status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        });
    }

    public function canClientCancel(Project $project): bool
    {
        return $project->approval_status === 'accepted'
            && $project->approved_at !== null
            && now()->lessThanOrEqualTo($project->approved_at->copy()->addDays(7));
    }

    private function assertClientOwnsProject(Project $project, User $user): void
    {
        if (
            ! $user->isUser()
            || ! Client::query()->where('email', $user->email)->whereKey($project->client_id)->exists()
        ) {
            abort(403);
        }
    }
}
