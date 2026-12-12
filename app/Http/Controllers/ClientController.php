<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Services\ClientService;
use App\Services\TaxSettingsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClientController extends Controller
{
    public function __construct(
        private ClientService $service,
        private TaxSettingsService $taxSettings,
    ) {}

    public function index(Request $request)
    {
        $taxRate = $this->taxSettings->currentRate();

        if ($request->expectsJson()) {
            return response()->json(
                Client::withCount('projects')->latest()->paginate(15)
            );
        }

        return Inertia::render('Clients', [
            'clients' => Client::with([
                    'projects:id,client_id,name,price,approval_status,archived_at',
                    'projects.milestones:id,project_id,title,amount,status',
                    'projects.milestones.invoice:id,milestone_id,tax_rate,tax_amount,total_amount_due,status',
                    'projects.milestones.invoice.payments:id,invoice_id,amount_paid',
                ])
                ->withCount('projects')
                ->orderBy('company_name')
                ->get()
                ->map(fn (Client $client) => [
                    'id'             => $client->id,
                    'company_name'   => $client->company_name,
                    'email'          => $client->email,
                    'projects_count' => $client->projects_count,
                    'billing'        => $this->service->billingSummary($client, $taxRate),
                ]),
        ]);
    }

    public function create()
    {
        return response()->json(['fields' => ['company_name', 'email']]);
    }

    public function store(StoreClientRequest $request)
    {
        $client = $this->service->createClient($request->validated());

        if (! $request->expectsJson()) {
            return redirect()->back()->with('success', "Client {$client->company_name} created successfully.");
        }

        return response()->json($client, 201);
    }

    public function update(UpdateClientRequest $request, Client $client)
    {
        $updated = $this->service->updateClient($client, $request->validated());

        return response()->json($updated);
    }
}
