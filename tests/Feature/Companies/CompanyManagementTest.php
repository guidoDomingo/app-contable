<?php

namespace Tests\Feature\Companies;

use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Companies\Index;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use LazilyRefreshDatabase;

    public function test_owner_can_create_company_and_is_assigned_to_it(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $owner = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($owner, ['legal_name' => 'Estudio Uno']);

        session(['active_firm_id' => $firm->id]);

        Livewire::actingAs($owner)->test(Index::class)
            ->set('legalName', 'Empresa Uno SA')->set('ruc', '1234567')->set('dv', '8')->call('createCompany')->assertHasNoErrors();

        $this->assertDatabaseHas('companies', ['accounting_firm_id' => $firm->id, 'ruc' => '1234567', 'dv' => '8']);
        $this->assertDatabaseHas('company_memberships', ['accounting_firm_id' => $firm->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('audit_events', ['accounting_firm_id' => $firm->id, 'event_type' => 'company.created']);
    }
}
