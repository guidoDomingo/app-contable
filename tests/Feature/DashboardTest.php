<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\AccountingFirm;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\FirmMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_redirects_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_select_assigned_company(): void
    {
        $user = User::factory()->create();
        $firm = AccountingFirm::factory()->create();
        $company = Company::factory()->create(['accounting_firm_id' => $firm->id]);
        FirmMembership::query()->create(['accounting_firm_id' => $firm->id, 'user_id' => $user->id, 'status' => 'active']);
        CompanyMembership::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'user_id' => $user->id]);

        Livewire::actingAs($user)->test(Dashboard::class)->call('selectCompany', $company->id)->assertSessionHas('active_company_id', $company->id);
    }
}
