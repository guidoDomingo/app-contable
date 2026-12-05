<?php

namespace Tests\Feature\Tenancy;

use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\AccountingFirm;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AccountingFirmTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_creates_a_firm_with_its_owner_and_audit_event_atomically(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $owner = User::factory()->create();

        $firm = app(CreateAccountingFirm::class)->handle($owner, ['legal_name' => 'Estudio Ñandutí']);

        $this->assertInstanceOf(AccountingFirm::class, $firm);
        $this->assertDatabaseHas('firm_memberships', ['accounting_firm_id' => $firm->id, 'user_id' => $owner->id, 'status' => 'active']);
        $this->assertDatabaseHas('audit_events', ['accounting_firm_id' => $firm->id, 'event_type' => 'accounting_firm.created']);
        $this->assertTrue($owner->hasFirmPermission($firm->id, 'companies.update'));
    }
}
