<?php

namespace Tests\Feature;

use App\Domain\Accounting\Actions\CloseFiscalYear;
use App\Domain\Accounting\Actions\CreateJournalEntry;
use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Accounting\Actions\PostJournalEntry;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Journal;
use App\Models\JournalEntryLine;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FiscalYearClosingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_fiscal_year_setup_requires_authentication(): void
    {
        $this->get(route('accounting.setup'))->assertRedirect(route('login'));
    }

    public function test_it_closes_income_accounts_and_transfers_profit(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80100003', 'dv' => '3', 'taxpayer_type' => null]);
        $year = app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);
        $period = AccountingPeriod::query()->where('company_id', $company->id)->where('number', 12)->firstOrFail();
        $journal = Journal::query()->where('company_id', $company->id)->firstOrFail();
        $accounts = Account::query()->where('company_id', $company->id)->pluck('id', 'code');
        $create = app(CreateJournalEntry::class);
        $post = app(PostJournalEntry::class);
        $sale = $create->handle($user, $company, $period, $journal, '2026-12-15', 'Venta', [['account_id' => $accounts['1.1.01'], 'description' => null, 'debit' => '200000', 'credit' => '0'], ['account_id' => $accounts['4.1.01'], 'description' => null, 'debit' => '0', 'credit' => '200000']]);
        $expense = $create->handle($user, $company, $period, $journal, '2026-12-20', 'Gasto', [['account_id' => $accounts['5.1.01'], 'description' => null, 'debit' => '50000', 'credit' => '0'], ['account_id' => $accounts['1.1.01'], 'description' => null, 'debit' => '0', 'credit' => '50000']]);
        $post->handle($user, $sale);
        $post->handle($user, $expense);

        $closing = app(CloseFiscalYear::class)->handle($user, $year, Account::query()->findOrFail($accounts['3.1.01']));

        $this->assertSame('posted', $closing->status);
        $this->assertSame('closed', $year->fresh()->status);
        $this->assertDatabaseCount('accounting_periods', 12);
        $this->assertDatabaseMissing('accounting_periods', ['fiscal_year_id' => $year->id, 'status' => 'open']);
        $this->assertEquals(150000, JournalEntryLine::query()->where('journal_entry_id', $closing->id)->where('account_id', $accounts['3.1.01'])->value('credit'));

        $this->expectException(ValidationException::class);
        app(CloseFiscalYear::class)->handle($user, $year->fresh(), Account::query()->findOrFail($accounts['3.1.01']));
    }
}
