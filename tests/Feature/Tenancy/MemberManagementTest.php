<?php

namespace Tests\Feature\Tenancy;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Members\Index;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use LazilyRefreshDatabase;

    public function test_owner_can_assign_existing_user_to_role_and_company(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'miembro@example.com']);
        $firm = app(CreateAccountingFirm::class)->handle($owner, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($owner, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '123456', 'dv' => '7', 'taxpayer_type' => null]);
        session(['active_firm_id' => $firm->id]);

        Livewire::actingAs($owner)->test(Index::class)->set('email', $member->email)->set('roleCode', 'accountant')->set('companyId', (string) $company->id)->call('assign')->assertHasNoErrors();

        $this->assertDatabaseHas('firm_memberships', ['accounting_firm_id' => $firm->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('company_memberships', ['company_id' => $company->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'firm_member.assigned', 'actor_user_id' => $owner->id]);
    }

    public function test_owner_can_deactivate_a_non_owner_member_without_deleting_history(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'auxiliar@example.com']);
        $firm = app(CreateAccountingFirm::class)->handle($owner, ['legal_name' => 'Estudio']);
        session(['active_firm_id' => $firm->id]);

        Livewire::actingAs($owner)->test(Index::class)->set('email', $member->email)->set('roleCode', 'assistant')->call('assign')->call('deactivate', $member->id);

        $this->assertDatabaseHas('firm_memberships', ['accounting_firm_id' => $firm->id, 'user_id' => $member->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'firm_member.deactivated', 'actor_user_id' => $owner->id]);
    }
}
