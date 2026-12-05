<?php

namespace Tests\Feature;

use App\Domain\Accounting\Actions\CreateJournalEntry;
use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Accounting\Actions\PostJournalEntry;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Banking\Index;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Journal;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_and_reconciles_a_bank_movement(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010002', 'dv' => '2', 'taxpayer_type' => null]);
        app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);
        $ledger = Account::query()->where('company_id', $company->id)->where('code', '1.1.02')->firstOrFail();
        $cash = Account::query()->where('company_id', $company->id)->where('code', '1.1.01')->firstOrFail();
        $period = AccountingPeriod::query()->where('company_id', $company->id)->where('number', 10)->firstOrFail();
        $journal = Journal::query()->where('company_id', $company->id)->firstOrFail();
        $entry = app(CreateJournalEntry::class)->handle($user, $company, $period, $journal, '2026-10-20', 'Depósito', [['account_id' => $ledger->id, 'description' => null, 'debit' => '50000', 'credit' => '0'], ['account_id' => $cash->id, 'description' => null, 'debit' => '0', 'credit' => '50000']]);
        app(PostJournalEntry::class)->handle($user, $entry);

        session(['active_company_id' => $company->id]);
        $component = Livewire::actingAs($user)->test(Index::class)->set('bankName', 'Banco Uno')->set('accountNumber', '****1234')->set('ledgerAccountId', (string) $ledger->id)->call('createAccount');
        $bankAccount = BankAccount::query()->where('company_id', $company->id)->firstOrFail();
        $component->set('bankAccountId', (string) $bankAccount->id)->set('description', 'Depósito')->set('amount', '50000')->call('addTransaction')->assertHasNoErrors();
        $transaction = BankTransaction::query()->firstOrFail();
        $component->set('matchLineIds.'.$transaction->id, (string) $entry->lines()->where('account_id', $ledger->id)->value('id'))->call('reconcile', $transaction->id)->assertHasNoErrors();

        $this->assertDatabaseHas('bank_transactions', ['id' => $transaction->id, 'status' => 'reconciled']);
        $this->assertDatabaseCount('reconciliation_matches', 1);
    }
}
