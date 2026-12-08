<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InvoicePayment;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\InvoiceService;
use Tests\TestCase;

class ResourceRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_access_project_index_but_not_project_creation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::create([
            'company_name' => 'Admin Client',
            'email' => 'admin-client@example.com',
        ]);
        Project::create([
            'client_id' => $client->id,
            'name' => 'Admin project',
            'price' => 100,
        ]);

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Admin project');

        $this->actingAs($admin)
            ->getJson(route('projects.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('projects.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('projects.store'), [
                'name' => 'Admin project',
                'client_id' => 1,
                'price' => '100.00',
            ])
            ->assertForbidden();
    }

    public function test_client_accounts_can_create_projects_for_their_own_client_record(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'email' => 'client@example.com',
        ]);
        $client = Client::create([
            'company_name' => 'Client Company',
            'email' => $user->email,
        ]);
        $otherClient = Client::create([
            'company_name' => 'Other Company',
            'email' => 'other@example.com',
        ]);
        Project::create([
            'client_id' => $otherClient->id,
            'name' => 'Other client project',
            'price' => 80,
        ]);

        $this->actingAs($user)
            ->get(route('projects.create'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'New client project',
                'client_id' => $otherClient->id,
                'price' => '125.00',
                'deadline' => now()->addMonth()->toDateString(),
            ])
            ->assertRedirect(route('projects.mine'));

        $this->assertDatabaseHas('projects', [
            'name' => 'New client project',
            'client_id' => $client->id,
            'default_tax_rate' => '0.1200',
        ]);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Tax Override Project',
                'client_id' => $client->id,
                'price' => '125.00',
                'deadline' => now()->addMonth()->toDateString(),
                'default_tax_rate' => 0.05,
            ])
            ->assertSessionHasErrors('default_tax_rate');

        $this->assertDatabaseMissing('projects', ['name' => 'Tax Override Project']);

        $this->actingAs($user)
            ->get(route('projects.mine'))
            ->assertOk()
            ->assertSee('New client project')
            ->assertDontSee('Other client project');
    }

    public function test_clients_can_edit_pending_projects_but_not_approved_or_rejected_projects(): void
    {
        $client = Client::create([
            'company_name' => 'Approval Client',
            'email' => 'approval-client@example.com',
        ]);
        $user = User::factory()->create([
            'role' => 'user',
            'email' => $client->email,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $acceptedProject = Project::create([
            'client_id' => $client->id,
            'name' => 'Accepted project',
            'price' => 100,
        ]);
        $rejectedProject = Project::create([
            'client_id' => $client->id,
            'name' => 'Rejected project',
            'price' => 200,
        ]);

        $this->actingAs($user)
            ->patch(route('projects.mine.update', $acceptedProject), [
                'name' => 'Accepted project edited',
                'price' => '125.00',
                'milestones_count' => '3',
                'milestone_titles' => ['Design', 'Build', 'Launch'],
            ])
            ->assertRedirect(route('projects.mine'));

        $this->actingAs($admin)
            ->patch(route('projects.update', $acceptedProject), [
                'name' => 'Changed before approval',
                'price' => '110.00',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('projects.approval.update', $acceptedProject), ['status' => 'accepted'])
            ->assertRedirect(route('projects.index'));

        $this->assertNotNull($acceptedProject->fresh()->approved_at);

        $this->actingAs($admin)
            ->patch(route('projects.update', $acceptedProject), [
                'name' => 'Approved project edited by admin',
                'price' => '130.00',
            ])
            ->assertRedirect(route('projects.index'));

        $this->actingAs($admin)
            ->patch(route('projects.approval.update', $rejectedProject), ['status' => 'rejected'])
            ->assertRedirect(route('projects.index'));

        $milestones = ProjectMilestone::where('project_id', $acceptedProject->id)->orderBy('id')->get();
        $this->assertSame(
            ['Design', 'Build', 'Launch'],
            $milestones->pluck('title')->all(),
        );
        $this->assertSame(
            ['43.34', '43.33', '43.33'],
            $milestones->map(fn (ProjectMilestone $milestone) => $milestone->amount)->all(),
        );

        $this->actingAs($user)
            ->patch(route('projects.mine.update', $acceptedProject), [
                'name' => 'Accepted project edited',
                'price' => '125.00',
                'milestones_count' => '2',
                'milestone_titles' => ['Design', 'Build'],
            ])
            ->assertForbidden();

        $this->assertSame(
            ['Design', 'Build', 'Launch'],
            ProjectMilestone::where('project_id', $acceptedProject->id)
                ->orderBy('id')
                ->get()
                ->pluck('title')
                ->all(),
        );
        $this->assertSame(
            ['43.34', '43.33', '43.33'],
            ProjectMilestone::where('project_id', $acceptedProject->id)
                ->orderBy('id')
                ->get()
                ->map(fn (ProjectMilestone $milestone) => $milestone->amount)
                ->all(),
        );

        $this->actingAs($user)
            ->patch(route('projects.mine.update', $rejectedProject), [
                'name' => 'Rejected project edited',
                'price' => '225.00',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('projects.update', $rejectedProject), [
                'name' => 'Rejected project edited by admin',
                'price' => '225.00',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $acceptedProject->id,
            'name' => 'Approved project edited by admin',
            'price' => '130.00',
            'approval_status' => 'accepted',
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $rejectedProject->id,
            'name' => 'Rejected project',
            'approval_status' => 'rejected',
        ]);
    }

    public function test_client_can_cancel_an_approved_project_within_seven_days_and_billing_is_preserved(): void
    {
        $client = Client::create([
            'company_name' => 'Cancellation Client',
            'email' => 'cancellation@example.com',
        ]);
        $user = User::factory()->create(['role' => 'user', 'email' => $client->email]);
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Cancellation Project',
            'price' => 100,
        ]);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Completed work',
            'amount' => 100,
            'due_date' => today()->addMonth()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->patch(route('projects.approval.update', $project), ['status' => 'accepted'])
            ->assertRedirect(route('projects.index'));

        $invoice = app(InvoiceService::class)->createInvoice(['milestone_id' => $milestone->id]);
        $payment = app(InvoiceService::class)->recordPayment($invoice, ['amount_paid' => 112]);

        $this->actingAs($user)
            ->patch(route('projects.client.cancel', $project))
            ->assertRedirect(route('projects.mine'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'approval_status' => 'cancelled',
        ]);
        $this->assertNotNull($project->fresh()->cancelled_at);
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('invoice_payments', [
            'id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount_paid' => '112.00',
        ]);
    }

    public function test_client_cannot_cancel_an_approved_project_after_seven_days(): void
    {
        $client = Client::create([
            'company_name' => 'Expired Cancellation Client',
            'email' => 'expired-cancellation@example.com',
        ]);
        $user = User::factory()->create(['role' => 'user', 'email' => $client->email]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Expired Cancellation Project',
            'approval_status' => 'accepted',
            'approved_at' => now()->subDays(8),
        ]);

        $this->actingAs($user)
            ->patch(route('projects.client.cancel', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'approval_status' => 'accepted',
            'cancelled_at' => null,
        ]);
    }

    public function test_invoice_routes_are_available_to_admins(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->getJson(route('invoices.index'))
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('invoices.create'))
            ->assertOk();
    }

    public function test_invoice_tax_is_fixed_and_cannot_be_overridden_by_requests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::create([
            'company_name' => 'Fixed Tax Client',
            'email' => 'fixed-tax@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Fixed Tax Project',
        ]);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Fixed Tax Milestone',
            'amount' => 100,
            'due_date' => today()->addMonth()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->postJson(route('invoices.store'), [
                'milestone_id' => $milestone->id,
                'tax_rate' => 0.05,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tax_rate');

        $response = $this->actingAs($admin)
            ->postJson(route('invoices.store'), ['milestone_id' => $milestone->id])
            ->assertCreated()
            ->assertJsonPath('tax_amount', '12.00')
            ->assertJsonPath('total_amount_due', '112.00');

        $invoiceId = $response->json('id');

        $this->patchJson(route('invoices.update', $invoiceId), ['tax_rate' => 0.05])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tax_rate');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'tax_rate' => '0.1200',
            'tax_amount' => '12.00',
            'total_amount_due' => '112.00',
        ]);
    }

    public function test_project_negotiation_is_locked_to_the_correct_party_and_turn(): void
    {
        $client = Client::create([
            'company_name' => 'Negotiation Client',
            'email' => 'negotiation@example.com',
        ]);
        $user = User::factory()->create(['role' => 'user', 'email' => $client->email]);
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Negotiation Project',
            'price' => 100,
            'approval_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('projects.counter', $project), ['admin_counter_price' => '120.00'])
            ->assertRedirect(route('invoices.index'));

        $this->actingAs($user)
            ->patch(route('projects.client.counter', $project), ['client_counter_price' => '130.00'])
            ->assertRedirect(route('invoices.index'));

        $this->actingAs($user)
            ->patch(route('projects.agree.counter', $project))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('projects.agree.client.counter', $project))
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'price' => '130.00',
            'approval_status' => 'accepted',
            'last_counter_by' => 'client',
        ]);
    }

    public function test_clients_cannot_counter_accept_or_reject_another_clients_project(): void
    {
        $owner = Client::create([
            'company_name' => 'Project Owner',
            'email' => 'project-owner@example.com',
        ]);
        $otherClient = Client::create([
            'company_name' => 'Other Project Client',
            'email' => 'other-project-client@example.com',
        ]);
        $user = User::factory()->create(['role' => 'user', 'email' => $otherClient->email]);
        $project = Project::create([
            'client_id' => $owner->id,
            'name' => 'Private Negotiation Project',
            'approval_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->patch(route('projects.client.counter', $project), ['client_counter_price' => '110.00'])
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('projects.agree.counter', $project))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('projects.client.reject', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'approval_status' => 'pending',
        ]);
    }

    public function test_client_and_milestone_routes_are_available_to_admins(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->getJson(route('clients.index'))
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('milestones.index'))
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('milestones.create'))
            ->assertOk();
    }

    public function test_admins_can_view_all_clients(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 16) as $number) {
            Client::create([
                'company_name' => "Client {$number}",
                'email' => "client{$number}@example.com",
            ]);
        }

        $this->actingAs($admin)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Client 16');
    }

    public function test_form_requests_reject_array_values_before_they_can_be_coerced(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::create([
            'company_name' => 'Input Validation Client',
            'email' => 'input-validation@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Input Validation Project',
        ]);
        $milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Input Validation Milestone',
            'amount' => 100,
            'due_date' => today()->addMonth()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->post(route('clients.store'), [
                'company_name' => ['Unexpected'],
                'email' => 'invalid-company@example.com',
            ])
            ->assertSessionHasErrors('company_name');

        $this->actingAs($admin)
            ->postJson(route('milestones.store'), [
                'project_id' => [$project->id],
                'title' => 'Unexpected project id',
                'amount' => '10.00',
                'due_date' => today()->addMonth()->toDateString(),
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('invoices.store'), [
                'milestone_id' => $milestone->id,
                'tax_rate' => ['12'],
            ])
            ->assertStatus(422);

        $this->assertDatabaseMissing('clients', ['email' => 'invalid-company@example.com']);
        $this->assertDatabaseMissing('invoices', ['milestone_id' => $milestone->id]);
    }

    public function test_invoice_search_rejects_non_string_query_input(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson(route('invoices.index', ['search' => ['Unexpected']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('search');
    }

    public function test_admin_project_update_rejects_array_client_ids(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::create([
            'company_name' => 'Project Update Client',
            'email' => 'project-update@example.com',
        ]);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Project Update Validation',
            'approval_status' => 'accepted',
        ]);

        $this->actingAs($admin)
            ->patch(route('projects.update', $project), [
                'client_id' => [$client->id],
                'name' => 'Updated Project Name',
            ])
            ->assertSessionHasErrors('client_id');
    }

    public function test_projects_allow_up_to_one_thousand_milestones(): void
    {
        $client = Client::create([
            'company_name' => 'Milestone Limit Client',
            'email' => 'milestone-limit@example.com',
        ]);
        $user = User::factory()->create([
            'role' => 'user',
            'email' => $client->email,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::create([
            'client_id' => $client->id,
            'name' => 'Milestone Limit Project',
            'price' => 1000,
        ]);
        $titles = array_map(
            fn (int $number) => 'Milestone '.$number,
            range(1, 1000),
        );

        $this->actingAs($user)
            ->patch(route('projects.mine.update', $project), [
                'name' => $project->name,
                'price' => '1000.00',
                'milestones_count' => '1000',
                'milestone_titles' => $titles,
            ])
            ->assertRedirect(route('projects.mine'));

        $this->assertSame(1000, ProjectMilestone::where('project_id', $project->id)->count());

        $titles[] = 'Milestone 1001';
        $this->actingAs($user)
            ->patch(route('projects.mine.update', $project), [
                'name' => $project->name,
                'price' => '1001.00',
                'milestones_count' => '1001',
                'milestone_titles' => $titles,
            ])
            ->assertSessionHasErrors('milestones_count');

        $project->update(['approval_status' => 'accepted']);
        $titles = array_slice($titles, 0, 1000);
        $this->actingAs($admin)
            ->patch(route('projects.update', $project), [
                'milestones_count' => '1000',
                'milestone_titles' => $titles,
            ])
            ->assertRedirect(route('projects.index'));

        $titles[] = 'Milestone 1001';
        $this->actingAs($admin)
            ->patch(route('projects.update', $project), [
                'milestones_count' => '1001',
                'milestone_titles' => $titles,
            ])
            ->assertSessionHasErrors('milestones_count');
    }
}
