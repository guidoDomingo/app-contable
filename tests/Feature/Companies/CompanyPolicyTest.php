<?php

namespace Tests\Feature\Companies;

use App\Models\AccountingFirm;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\FirmMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CompanyPolicyTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use LazilyRefreshDatabase;

    public function test_an_active_authorized_member_can_view_the_company(): void
    {
        $user = User::factory()->create();
        $firm = AccountingFirm::factory()->create();
        $company = Company::factory()->create(['accounting_firm_id' => $firm->id]);
        FirmMembership::query()->create(['accounting_firm_id' => $firm->id, 'user_id' => $user->id, 'status' => 'active']);
        CompanyMembership::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'user_id' => $user->id]);

        $this->assertTrue($user->can('view', $company));
    }
}
