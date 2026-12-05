<?php

namespace Tests\Feature\Tenancy;

use App\Models\AccountingFirm;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\FirmMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use LazilyRefreshDatabase;

    public function test_a_user_cannot_view_a_company_from_another_firm(): void
    {
        $user = User::factory()->create();
        $ownFirm = AccountingFirm::factory()->create();
        $otherCompany = Company::factory()->create();
        FirmMembership::query()->create(['accounting_firm_id' => $ownFirm->id, 'user_id' => $user->id, 'status' => 'active']);
        CompanyMembership::query()->create(['accounting_firm_id' => $otherCompany->accounting_firm_id, 'company_id' => $otherCompany->id, 'user_id' => $user->id]);

        $this->assertFalse($user->can('view', $otherCompany));
    }
}
