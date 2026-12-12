<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoicePaymentRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Requests\UpdateInvoicePaymentRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Services\InvoiceService;
use App\Services\TaxSettingsService;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function __construct(
        private InvoiceService $service,
        private TaxSettingsService $taxSettings,
    ) {}

    public function index()
    {
        $filters = request()->validate([
            'status' => ['sometimes', 'nullable', 'string', 'in:all,unpaid,partial,paid'],
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'client_id' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:clients,id'],
            'invoice_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'milestone_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $user    = request()->user();
        $isAdmin = $user?->isAdmin();
        $taxRate = $this->taxSettings->currentRate();
        $clientIdFilter = $isAdmin && filled($filters['client_id'] ?? null)
            ? (int) $filters['client_id']
            : null;

        // For client role, scope to their own client record
        $clientRecord = ! $isAdmin
            ? \App\Models\Client::where('email', $user->email)->first()
            : null;

        $invoiceQuery = Invoice::with([
            'milestone:id,project_id,title,amount',
            'milestone.project:id,client_id,name',
            'milestone.project.client:id,company_name',
            'payments:id,invoice_id,amount_paid,paid_at,method',
        ])->latest();
        if (! $isAdmin && $clientRecord) {
            $invoiceQuery->whereHas('milestone.project', fn ($q) => $q->where('client_id', $clientRecord->id));
        } elseif (! $isAdmin) {
            $invoiceQuery->whereRaw('1 = 0'); // no client record — show nothing
        }
        if ($clientIdFilter !== null) {
            $invoiceQuery->whereHas(
                'milestone.project',
                fn ($query) => $query->where('client_id', $clientIdFilter),
            );
        }

        $invoiceCounts = (clone $invoiceQuery)
            ->reorder()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $statusFilter = $filters['status'] ?? 'all';
        if ($statusFilter !== 'all') {
            $invoiceQuery->where('status', $statusFilter);
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $invoiceQuery->where(function ($query) use ($search) {
                $matchRelated = function ($milestoneQuery) use ($search) {
                    $milestoneQuery->where('title', 'like', "%{$search}%")
                        ->orWhereHas('project', function ($projectQuery) use ($search) {
                            $projectQuery->where('name', 'like', "%{$search}%")
                                ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('company_name', 'like', "%{$search}%"));
                        });
                };

                if (ctype_digit($search)) {
                    $query->where('id', (int) $search)
                        ->orWhereHas('milestone', $matchRelated);
                } else {
                    $query->whereHas('milestone', $matchRelated);
                }
            });
        }

        $invoiceId = $filters['invoice_id'] ?? null;
        if ($invoiceId !== null) {
            $invoiceQuery->whereKey((int) $invoiceId);
        }

        $invoices = $invoiceQuery
            ->select(['id', 'milestone_id', 'tax_rate', 'tax_amount', 'total_amount_due', 'status', 'progress_percent', 'created_at', 'updated_at'])
            ->paginate(15);

        $invoiceRows = $invoices->getCollection()->map(function (Invoice $invoice) {
            $row = $invoice->toArray();
            $row['subtotal'] = (float) $invoice->milestone->amount;
            $row['amount_paid'] = (float) $invoice->amountPaid();
            $row['balance_due'] = (float) $invoice->balanceDue();

            return $row;
        });
        $invoices->setCollection($invoiceRows);

        $availableMilestones = $isAdmin
            ? ProjectMilestone::whereDoesntHave('invoice')
                ->with(['project:id,name', 'project.client:id,company_name'])
                ->orderBy('id')
                ->get()
                ->map(fn (ProjectMilestone $milestone) => [
                    'id' => $milestone->id,
                    'title' => $milestone->title,
                    'amount' => (float) $milestone->amount,
                    'project_name' => $milestone->project?->name,
                    'tax_rate' => $taxRate,
                    'client_name' => $milestone->project?->client?->company_name,
                ])
            : collect();
        $selectedMilestoneId = null;
        $requestedMilestoneId = $filters['milestone_id'] ?? null;
        if ($isAdmin && $requestedMilestoneId !== null) {
            $requestedId = (int) $requestedMilestoneId;
            if ($availableMilestones->contains('id', $requestedId)) {
                $selectedMilestoneId = $requestedId;
            }
        }

        $proposalQuery = Project::query()
            ->select([
                'id', 'client_id', 'name', 'description', 'price', 'admin_counter_price',
                'client_counter_price', 'last_counter_by', 'deadline', 'approval_status',
            ])
            ->with('client:id,company_name')
            ->whereIn('approval_status', ['pending', 'countered', 'rejected'])
            ->whereNull('archived_at')
            ->latest();
        if (! $isAdmin && $clientRecord) {
            $proposalQuery->where('client_id', $clientRecord->id);
        } elseif (! $isAdmin) {
            $proposalQuery->whereRaw('1 = 0');
        }

        $proposals = $proposalQuery->get()->map(fn (Project $p) => [
            'id'                   => $p->id,
            'name'                 => $p->name,
            'description'          => $p->description,
            'tax_rate'             => $taxRate,
            'price'                => (float) $p->price,
            'admin_counter_price'  => $p->admin_counter_price  ? (float) $p->admin_counter_price  : null,
            'client_counter_price' => $p->client_counter_price ? (float) $p->client_counter_price : null,
            'last_counter_by'      => $p->last_counter_by,
            'client'               => $p->client?->company_name,
            'deadline'             => $p->deadline?->toDateString(),
            'approval_status'      => $p->approval_status,
        ]);
        $clients = $isAdmin
            ? Client::query()
                ->whereHas('projects.milestones.invoice')
                ->orderBy('company_name')
                ->get(['id', 'company_name'])
            : collect();

        if (! request()->expectsJson()) {
            return Inertia::render('Invoices', [
                'invoices'  => $invoices,
                'proposals' => $proposals,
                'clients' => $clients,
                'available_milestones' => $availableMilestones,
                'selected_milestone_id' => $selectedMilestoneId,
                'invoice_pagination' => [
                    'current_page' => $invoices->currentPage(),
                    'last_page' => $invoices->lastPage(),
                    'per_page' => $invoices->perPage(),
                    'total' => $invoices->total(),
                    'from' => $invoices->firstItem(),
                    'to' => $invoices->lastItem(),
                ],
                'invoice_counts' => [
                    'all' => array_sum($invoiceCounts),
                    'unpaid' => (int) ($invoiceCounts['unpaid'] ?? 0),
                    'partial' => (int) ($invoiceCounts['partial'] ?? 0),
                    'paid' => (int) ($invoiceCounts['paid'] ?? 0),
                ],
                'filters' => [
                    'status' => $statusFilter,
                    'search' => $search,
                    'client_id' => $clientIdFilter,
                    'invoice_id' => ctype_digit((string) $invoiceId) ? (int) $invoiceId : null,
                ],
            ]);
        }

        return response()->json($invoices);
    }

    public function create()
    {
        return response()->json([
            'milestones' => ProjectMilestone::whereDoesntHave('invoice')
                ->with(['project:id,name', 'project.client:id,company_name'])
                ->get(['id', 'project_id', 'title', 'amount'])
                ->map(fn (ProjectMilestone $milestone) => [
                    'id' => $milestone->id,
                    'title' => $milestone->title,
                    'amount' => (float) $milestone->amount,
                    'project_name' => $milestone->project?->name,
                    'client_name' => $milestone->project?->client?->company_name,
                ]),
        ]);
    }

    public function store(StoreInvoiceRequest $request)
    {
        $invoice = $this->service->createInvoice($request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('invoices.index')->with('success', 'Invoice created successfully.');
        }

        return response()->json(
            $invoice->load('milestone.project.client'),
            201
        );
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        $updated = $this->service->updateInvoice($invoice, $request->validated());

        if ($request->expectsJson()) {
            return response()->json($updated);
        }

        return back()->with('success', 'Invoice updated successfully.');
    }

    public function storePayment(StoreInvoicePaymentRequest $request, Invoice $invoice)
    {
        $payment = $this->service->recordPayment($invoice, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('invoices.index')->with('success', 'Payment recorded successfully.');
        }

        return response()->json($payment->load('invoice'), 201);
    }

    public function updatePayment(
        UpdateInvoicePaymentRequest $request,
        Invoice $invoice,
        InvoicePayment $payment,
    ) {
        $updated = $this->service->updatePayment(
            $invoice,
            $payment,
            $request->validated(),
        );

        if ($request->expectsJson()) {
            return response()->json($updated->load('invoice'));
        }

        return redirect()->route('invoices.index')->with('success', 'Payment updated successfully.');
    }
}