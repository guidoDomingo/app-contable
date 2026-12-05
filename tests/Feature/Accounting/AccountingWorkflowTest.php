<?php

namespace Tests\Feature\Accounting;

use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AccountingWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_initialization_creates_periods_journal_and_base_accounts_idempotently(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80012345', 'dv' => '6', 'taxpayer_type' => null]);

        app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);
        app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);

        $this->assertDatabaseCount('fiscal_years', 1);
        $this->assertDatabaseCount('accounting_periods', 12);
        $this->assertDatabaseCount('journals', 1);
        $this->assertDatabaseCount('accounts', 11);
    }
}
