<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Services\ClientService;
use App\Services\InvoiceService;
use App\Services\ProjectMilestoneService;
use App\Services\ProjectService;
use App\Services\TaxSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServiceLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_milestone_creation_defaults_to_pending_status(): void
    {
        $client = Client::create([
            'company_name' => 'Milestone Test Client',
            'email' => 'milestone@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Milestone Test Project',
        ]);

        $milestone = app(ProjectMilestoneService::class)->createMilestone([
            'project_id' => $project->id,
            'title' => '  <b>Design</b>  ',
            'amount' => '$125.50',
            'due_date' => today()->addMonth()->toDateString(),
        ]);

        $this->assertSame('pending', $milestone->status);
        $this->assertSame('Design', $milestone->title);
        $this->assertEquals('125.50', $milestone->amount);
    }

    public function test_client_email_is_lowercased(): void
    {
        $client = app(ClientService::class)->createClient([
            'company_name' => '  <b>Example Corp</b>  ',
            'email' => '  Example@GMAIL.com ',
        ]);

        $this->assertSame('Example Corp', $client->company_name);
        $this->assertSame('example@gmail.com', $client->email);
    }

    public function test_project_price_is_stored(): void
    {
        $client = Client::create([
            'company_name' => 'Price Test Client',
            'email' => 'price@example.com',
        ]);

        $project = app(ProjectService::class)->createProject([
            'client_id' => $client->id,
            'name' => '  <b>Priced Project</b>  ',
            'price' => '$12,500.50',
            'deadline' => now()->addYear()->toDateString(),
        ]);

        $this->assertSame('Priced Project', $project->name);
        $this->assertEquals('12500.50', $project->price);
        $this->assertEquals('0.1200', $project->default_tax_rate);
    }

    public function test_project_service_rejects_tax_rate_overrides(): void
    {
        $client = Client::create([
            'company_name' => 'Tax Override Client',
            'email' => 'tax-override@example.com',
        ]);

        $this->expectException(ValidationException::class);

        app(ProjectService::class)->createProject([
            'client_id' => $client->id,
            'name' => 'Tax Override Project',
            'price' => 100,
            'deadline' => now()->addYear()->toDateString(),
            'default_tax_rate' => 0.05,
        ]);
    }

    public function test_service_rejects_malformed_currency_input(): void
    {
        $client = Client::create([
            'company_name' => 'Malformed Price Client',
            'email' => 'malformed-price@example.com',
        ]);

        $this->expectException(ValidationException::class);

        app(ProjectService::class)->createProject([
            'client_id' => $client->id,
            'name' => 'Malformed Price Project',
            'price' => '1not2.00',
            'deadline' => now()->addYear()->toDateString(),
        ]);
    }

    public function test_project_price_cannot_exceed_its_database_column_limit(): void
    {
        $client = Client::create([
            'company_name' => 'Large Price Client',
            'email' => 'large-price@example.com',
        ]);

        $this->expectException(ValidationException::class);

        app(ProjectService::class)->createProject([
            'client_id' => $client->id,
            'name' => 'Too Expensive Project',
            'price' => '10000000000.00',
            'deadline' => now()->addYear()->toDateString(),
        ]);
    }

    public function test_project_service_rejects_more_than_one_hundred_milestones(): void
    {
        $client = Client::create([
            'company_name' => 'Milestone Limit Client',
            'email' => 'milestone-limit@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Milestone Limit Project',
        ]);

        $this->expectException(ValidationException::class);

        app(ProjectService::class)->updateProject($project, [
            'milestones_count' => 101,
            'milestone_titles' => array_fill(0, 101, 'Milestone'),
        ]);
    }

    public function test_service_layer_rejects_invalid_client_project_and_milestone_input(): void
    {
        $clientService = app(ClientService::class);
        $projectService = app(ProjectService::class);
        $milestoneService = app(ProjectMilestoneService::class);

        try {
            $clientService->createClient([
                'company_name' => 'Example Corp',
                'email' => 'not-an-email',
            ]);
            $this->fail('Invalid client email should be rejected.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $client = Client::create([
            'company_name' => 'Validation Test Client',
            'email' => 'validation@example.com',
        ]);

        try {
            $projectService->createProject([
                'client_id' => $client->id,
                'name' => 'Missing deadline',
                'price' => 100,
            ]);
            $this->fail('A project without a deadline should be rejected.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Milestone validation project',
        ]);

        try {
            $milestoneService->createMilestone([
                'project_id' => $project->id,
                'title' => 'Invalid amount',
                'amount' => -1,
                'due_date' => today()->addMonth()->toDateString(),
            ]);
            $this->fail('A negative milestone amount should be rejected.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_invoice_uses_the_global_tax_rate(): void
    {
        $milestone = $this->createMilestone(1500);
        app(TaxSettingsService::class)->updateRate(0.075);

        $invoice = app(InvoiceService::class)->createInvoice([
            'milestone_id' => $milestone->id,
        ]);

        $this->assertEquals('0.0750', $invoice->tax_rate);
        $this->assertEquals('112.50', $invoice->tax_amount);
        $this->assertEquals('1612.50', $invoice->total_amount_due);
        $this->assertSame('invoiced', $milestone->fresh()->status);
    }

    public function test_client_billing_summary_uses_stored_invoice_totals_and_current_rate_for_uninvoiced_work(): void
    {
        $client = Client::create([
            'company_name' => 'Billing Summary Client',
            'email' => 'billing-summary@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Billing Summary Project',
        ]);
        $invoicedMilestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Invoiced work',
            'amount' => 100,
            'due_date' => today()->addMonth()->toDateString(),
        ]);
        ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Uninvoiced work',
            'amount' => 200,
            'due_date' => today()->addMonth()->toDateString(),
        ]);
        app(TaxSettingsService::class)->updateRate(0.10);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->createInvoice(['milestone_id' => $invoicedMilestone->id]);
        $invoiceService->recordPayment($invoice, ['amount_paid' => 50]);

        $summary = app(ClientService::class)
            ->billingSummary($client->load('projects.milestones.invoice.payments'), 0.12);

        $this->assertSame([
            'subtotal' => 300.0,
            'tax' => 34.0,
            'total_due' => 334.0,
            'paid' => 50.0,
            'balance' => 284.0,
        ], $summary);
    }

    public function test_invoice_service_rejects_tax_rate_overrides(): void
    {
        $milestone = $this->createMilestone(1500);

        $this->expectException(ValidationException::class);

        app(InvoiceService::class)->createInvoice([
            'milestone_id' => $milestone->id,
            'tax_rate' => 0.05,
        ]);
    }

    public function test_tax_migration_normalizes_existing_invoices_and_reconciles_payments(): void
    {
        $milestone = $this->createMilestone(100);
        $project = $milestone->project;
        $project->update(['default_tax_rate' => 0.05]);
        $invoice = Invoice::create([
            'milestone_id' => $milestone->id,
            'tax_rate' => 0.05,
            'tax_amount' => 5,
            'total_amount_due' => 105,
            'status' => 'paid',
        ]);
        InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => 100,
            'paid_at' => now(),
            'method' => 'bank_transfer',
        ]);

        $migration = require base_path('database/migrations/2026_12_08_133100_enforce_twelve_percent_tax.php');
        $migration->up();

        $this->assertEquals('0.1200', $project->fresh()->default_tax_rate);
        $this->assertEquals('0.1200', $invoice->fresh()->tax_rate);
        $this->assertEquals('12.00', $invoice->fresh()->tax_amount);
        $this->assertEquals('112.00', $invoice->fresh()->total_amount_due);
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->assertSame('invoiced', $milestone->fresh()->status);
    }

    public function test_invoice_total_cannot_exceed_its_database_column_limit(): void
    {
        $milestone = $this->createMilestone(9999999999.99);

        $this->expectException(ValidationException::class);

        app(InvoiceService::class)->createInvoice([
            'milestone_id' => $milestone->id,
        ]);
    }

    public function test_payment_marks_invoice_and_milestone_paid(): void
    {
        $milestone = $this->createMilestone(1000);
        $service = app(InvoiceService::class);
        $invoice = $service->createInvoice([
            'milestone_id' => $milestone->id,
        ]);

        $service->recordPayment($invoice, [
            'amount_paid' => 1120,
            'method' => 'bank_transfer',
        ]);

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('paid', $milestone->fresh()->status);
    }

    public function test_payment_cannot_exceed_invoice_balance(): void
    {
        $service = app(InvoiceService::class);
        $invoice = $service->createInvoice([
            'milestone_id' => $this->createMilestone(100)->id,
        ]);

        $this->expectException(ValidationException::class);

        $service->recordPayment($invoice, ['amount_paid' => 113]);
    }

    public function test_invoice_cannot_be_marked_paid_without_full_payment(): void
    {
        $service = app(InvoiceService::class);
        $invoice = $service->createInvoice([
            'milestone_id' => $this->createMilestone(100)->id,
        ]);

        $this->expectException(ValidationException::class);

        $service->updateInvoice($invoice, ['status' => 'paid']);
    }

    public function test_admin_can_edit_payment_and_status_resynchronizes(): void
    {
        $service = app(InvoiceService::class);
        $milestone = $this->createMilestone(100);
        $invoice = $service->createInvoice([
            'milestone_id' => $milestone->id,
        ]);
        $payment = $service->recordPayment($invoice, [
            'amount_paid' => 50,
            'paid_at' => '2026-11-18',
            'method' => 'bank_transfer',
        ]);

        $updated = $service->updatePayment($invoice, $payment, [
            'amount_paid' => 112,
            'paid_at' => '2026-11-18',
            'method' => 'gcash',
        ]);

        $this->assertEquals('112.00', $updated->amount_paid);
        $this->assertSame('gcash', $updated->method);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('paid', $milestone->fresh()->status);
    }

    private function createMilestone(float $amount): ProjectMilestone
    {
        $client = Client::create([
            'company_name' => 'Test Client',
            'email' => 'test@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Test Project '.uniqid(),
        ]);

        return ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Test Milestone',
            'amount' => $amount,
            'due_date' => '2026-11-30',
        ]);
    }
}
