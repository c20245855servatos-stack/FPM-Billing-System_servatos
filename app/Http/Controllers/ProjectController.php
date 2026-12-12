<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\AdminCounterProjectRequest;
use App\Http\Requests\ClientCounterProjectRequest;
use App\Http\Requests\UpdateClientProjectRequest;
use App\Http\Requests\UpdateProjectApprovalRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Services\ProjectService;
use App\Services\TaxSettingsService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function __construct(
        private ProjectService $service,
        private TaxSettingsService $taxSettings,
    ) {}

    private function mapProject(Project $project, float $taxRate): array
    {
        return [
            'id'                   => $project->id,
            'name'                 => $project->name,
            'description'          => $project->description,
            'deadline'             => $project->deadline?->toDateString(),
            'price'                => (float) $project->price,
            'tax_rate'             => $taxRate,
            'approved_at'          => $project->approved_at?->toIso8601String(),
            'cancel_until'         => $project->approved_at?->copy()->addDays(7)->toIso8601String(),
            'can_cancel'           => $this->canClientCancel($project),
            'admin_counter_price'  => $project->admin_counter_price  ? (float) $project->admin_counter_price  : null,
            'client_counter_price' => $project->client_counter_price ? (float) $project->client_counter_price : null,
            'last_counter_by'      => $project->last_counter_by,
            'client'               => $project->client?->company_name,
            'approval_status'      => $project->approval_status,
            'milestones_count'     => $project->milestones_count,
            'is_archived'          => $project->isArchived(),
            'milestones'           => $project->milestones->map(fn (ProjectMilestone $milestone) => [
                'id'             => $milestone->id,
                'title'          => $milestone->title,
                'amount'         => (float) $milestone->amount,
                'status'         => $milestone->status,
                'invoice_id'     => $milestone->invoice?->id,
                'tax_rate'       => $milestone->invoice ? (float) $milestone->invoice->tax_rate : null,
                'tax_amount'     => $milestone->invoice ? (float) $milestone->invoice->tax_amount : null,
                'total_due'      => $milestone->invoice ? (float) $milestone->invoice->total_amount_due : null,
                'invoice_status' => $milestone->invoice?->status,
                'amount_paid'    => $milestone->invoice
                    ? (float) $milestone->invoice->payments->sum('amount_paid')
                    : 0.0,
            ]),
        ];
    }

    // 1. index — paginated, with optional ?show=archived toggle
    public function index()
    {
        $taxRate = $this->taxSettings->currentRate();

        if (request()->expectsJson()) {
            $projects = Project::query()
                ->select([
                    'id', 'client_id', 'name', 'description', 'deadline', 'price',
                    'admin_counter_price', 'client_counter_price',
                    'last_counter_by', 'approval_status', 'archived_at',
                ])
                ->with('client:id,company_name')
                ->active()
                ->latest()
                ->paginate(10);

            $projects->getCollection()->each(function (Project $project) use ($taxRate): void {
                $project->setAttribute('tax_rate', $taxRate);
                $project->setAttribute('default_tax_rate', $taxRate);
            });

            return response()->json($projects);
        }

        $showArchived = request()->boolean('show_archived');

        $query = Project::query()
            ->with('client:id,company_name')
            ->with(['milestones' => fn ($q) => $q->with('invoice.payments')->orderBy('id')])
            ->withCount('milestones')
            ->latest();

        $query = $showArchived ? $query->archived() : $query->active();

        $paginator = $query->paginate(10)->withQueryString();

        return Inertia::render('Projects', [
            'projects'      => $paginator->getCollection()->map(fn (Project $p) => $this->mapProject($p, $taxRate)),
            'show_archived' => $showArchived,
            'pagination'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    // 2. create
    public function create()
    {
        return response()->json(['clients' => $this->clientForCurrentUser()]);
    }

    public function createInertia()
    {
        return Inertia::render('CreateProject', [
            'clients' => $this->clientForCurrentUser(),
        ]);
    }

    // 3. store
    public function store(StoreProjectRequest $request)
    {
        $project = $this->service->createProject($request->validated());

        if ($request->expectsJson()) {
            return response()->json($project->load('client'), 201);
        }

        return redirect()->route('projects.mine')->with('success', 'Project created successfully.');
    }

    public function mine()
    {
        $user   = request()->user();
        $client = Client::where('email', $user->email)->first();

        $taxRate = $this->taxSettings->currentRate();
        $paginator = $client
            ? $client->projects()
                ->with(['milestones' => fn ($q) => $q->with('invoice.payments')->orderBy('id')])
                ->withCount('milestones')
                ->active()
                ->latest()
                ->paginate(5)
                ->withQueryString()
            : null;
        $projects = $paginator
            ? $paginator->getCollection()
                ->map(fn (Project $project) => $this->mapProject($project, $taxRate))
            : collect();
        $pagination = $paginator ? [
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'from'         => $paginator->firstItem(),
            'to'           => $paginator->lastItem(),
        ] : null;

        // Also pass pending/countered proposals so client can see/act on them
        $proposals = $client
            ? $client->projects()
                ->whereIn('approval_status', ['pending', 'countered', 'rejected'])
                ->whereNull('archived_at')
                ->latest()
                ->get()
                ->map(fn (Project $p) => [
                    'id'                   => $p->id,
                    'name'                 => $p->name,
                    'description'          => $p->description,
                    'deadline'             => $p->deadline?->toDateString(),
                    'price'                => (float) $p->price,
                    'tax_rate'             => $taxRate,
                    'approved_at'          => $p->approved_at?->toIso8601String(),
                    'cancel_until'         => $p->approved_at?->copy()->addDays(7)->toIso8601String(),
                    'can_cancel'           => $this->canClientCancel($p),
                    'admin_counter_price'  => $p->admin_counter_price  ? (float) $p->admin_counter_price  : null,
                    'client_counter_price' => $p->client_counter_price ? (float) $p->client_counter_price : null,
                    'last_counter_by'      => $p->last_counter_by,
                    'approval_status'      => $p->approval_status,
                ])
            : collect();

        return Inertia::render('Projects', [
            'projects'   => $projects,
            'proposals'  => $proposals,
            'pagination' => $pagination,
        ]);
    }

    private function clientForCurrentUser(): array
    {
        $user = request()->user();
        if (! $user?->isUser()) return [];
        $client = Client::where('email', $user->email)->first(['id', 'company_name']);
        return $client ? [$client] : [];
    }

    // 4. update
    public function update(UpdateProjectRequest $request, Project $project)
    {
        $updated = $this->service->updateProject($project, $request->validated());

        if ($request->expectsJson()) {
            return response()->json($updated->load('client'));
        }

        return redirect()->route('projects.index')->with('success', 'Project updated successfully.');
    }

    public function updateClient(UpdateClientProjectRequest $request, Project $project)
    {
        $this->service->updateProject($project, $request->validated());
        return redirect()->route('projects.mine')->with('success', 'Project updated successfully.');
    }

    public function updateApproval(UpdateProjectApprovalRequest $request, Project $project)
    {
        $status = $request->validated('status');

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

        return redirect()->route('projects.index');
    }

    // Admin counters with a different price
    public function counter(AdminCounterProjectRequest $request, Project $project)
    {
        $price = round((float) $request->validated('admin_counter_price'), 2);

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
                'admin_counter_price'  => $price,
                'client_counter_price' => null,
                'last_counter_by'      => 'admin',
                'approval_status'      => 'countered',
            ]);
        });

        return redirect()->route('invoices.index')->with('success', 'Counter offer sent to client.');
    }

    // Client counters back — allowed whenever status=countered and it was admin's last move
    // Also allowed when last_counter_by is null (legacy rows where admin countered before the column existed)
    public function clientCounter(ClientCounterProjectRequest $request, Project $project)
    {
        $price = round((float) $request->validated('client_counter_price'), 2);

        DB::transaction(function () use ($project, $price): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject);
            $canCounter = $lockedProject->approval_status === 'countered'
                && in_array($lockedProject->last_counter_by, ['admin', null], true);

            if (! $canCounter) {
                abort(403, 'It is not your turn to counter.');
            }

            $lockedProject->update([
                'client_counter_price' => $price,
                'last_counter_by'      => 'client',
                'approval_status'      => 'countered',
            ]);
        });

        return redirect()->route('invoices.index')->with('success', 'Counter offer sent to admin.');
    }

    // Client agrees to the admin's latest counter
    public function agreeCounter(Project $project)
    {
        DB::transaction(function () use ($project): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject);

            if (
                $lockedProject->approval_status !== 'countered'
                || ! in_array($lockedProject->last_counter_by, ['admin', null], true)
            ) {
                abort(403, 'There is no admin counter offer to accept.');
            }

            $agreedPrice = $lockedProject->admin_counter_price ?? $lockedProject->price;
            $approvedAt = now();

            $lockedProject->update([
                'price'            => $agreedPrice,
                'approval_status'  => 'accepted',
                'client_agreed_at' => $approvedAt,
                'approved_at'      => $approvedAt,
            ]);
        });

        return redirect()->route('projects.mine')->with('success', 'You agreed to the counter offer. Your project is now active.');
    }

    // Admin agrees to client's counter — allowed whenever client has the last counter
    public function agreeClientCounter(Project $project)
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
                'price'            => $lockedProject->client_counter_price,
                'approval_status'  => 'accepted',
                'client_agreed_at' => $approvedAt,
                'approved_at'      => $approvedAt,
            ]);
        });

        return redirect()->route('invoices.index')->with('success', "Accepted the client's counter. Project is now active.");
    }

    // Client rejects — close the negotiation
    public function rejectByClient(Project $project)
    {
        DB::transaction(function () use ($project): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject);

            if (! in_array($lockedProject->approval_status, ['pending', 'countered'])) {
                abort(403);
            }

            $lockedProject->update(['approval_status' => 'rejected']);
        });

        return redirect()->route('invoices.index')->with('success', 'Proposal rejected.');
    }

    public function cancelByClient(Project $project)
    {
        DB::transaction(function () use ($project): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertClientOwnsProject($lockedProject);

            if (
                $lockedProject->approval_status !== 'accepted'
                || ! $lockedProject->approved_at
                || now()->greaterThan($lockedProject->approved_at->copy()->addDays(7))
            ) {
                abort(403, 'Projects can only be cancelled within 7 days after approval.');
            }

            $lockedProject->update([
                'approval_status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        });

        return redirect()->route('projects.mine')->with('success', 'Project cancelled. Existing invoices and payment history were kept.');
    }

    private function assertClientOwnsProject(Project $project): void
    {
        $user = request()->user();

        if (! $user?->isUser() || ! Client::where('email', $user->email)->whereKey($project->client_id)->exists()) {
            abort(403);
        }
    }

    private function canClientCancel(Project $project): bool
    {
        return $project->approval_status === 'accepted'
            && $project->approved_at !== null
            && now()->lessThanOrEqualTo($project->approved_at->copy()->addDays(7));
    }

    public function archive(Project $project)
    {
        $project->update(['archived_at' => now()]);
        return redirect()->back()->with('success', "{$project->name} has been archived.");
    }

    // Restore an archived project
    public function unarchive(Project $project)
    {
        $project->update(['archived_at' => null]);
        return redirect()->back()->with('success', "{$project->name} has been restored.");
    }
}
