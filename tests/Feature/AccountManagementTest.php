<?php

namespace Tests\Feature;

use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Accounting\Accounts;
use App\Models\AccountType;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_owner_can_create_an_account_for_the_active_company(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80100001', 'dv' => '1', 'taxpayer_type' => null]);
        app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);
        session(['active_company_id' => $company->id]);
        $type = AccountType::query()->where('code', 'asset')->firstOrFail();

        Livewire::actingAs($user)->test(Accounts::class)->set('code', '1.1.99')->set('name', 'Otros activos')->set('accountTypeId', (string) $type->id)->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('accounts', ['company_id' => $company->id, 'code' => '1.1.99']);
    }
}
