<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_admin_dashboard_reports_paid_billed_and_outstanding_revenue(): void
    {
        $now = now()->startOfMonth()->addDays(10)->setTime(12, 0);
        $this->travelTo($now);

        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::create([
            'company_name' => 'Revenue Report Client',
            'email' => 'revenue-report@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Revenue Report Project',
            'default_tax_rate' => 0.12,
        ]);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Invoiced milestone',
            'amount' => 1000,
            'due_date' => $now->toDateString(),
            'status' => 'invoiced',
        ]);
        $invoice = Invoice::create([
            'milestone_id' => $milestone->id,
            'tax_rate' => 0.12,
            'tax_amount' => 120,
            'total_amount_due' => 1120,
            'status' => 'partial',
        ]);
        InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => 200,
            'paid_at' => $now->copy()->subDays(2),
            'method' => 'bank_transfer',
        ]);
        InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => 100,
            'paid_at' => $now->copy()->subMonth(),
            'method' => 'bank_transfer',
        ]);
        ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Unbilled milestone',
            'amount' => 500,
            'due_date' => $now->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summary.paid_amount', 300)
                ->where('revenueReport.weekly_paid', 200)
                ->where('revenueReport.monthly_paid', 200)
                ->where('revenueReport.total_billed', 1680)
                ->where('revenueReport.unpaid_amount', 1380)
            );
    }
}
