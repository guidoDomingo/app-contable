<?php

namespace Tests\Feature\Accounting;

use App\Domain\Accounting\Actions\CloseAccountingPeriod;
use App\Domain\Accounting\Actions\PostJournalEntry;
use App\Domain\Accounting\Actions\ReverseJournalEntry;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Accounting\Reports;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AccountType;
use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PostJournalEntryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_balanced_draft_is_posted_with_atomic_number(): void
    {
        [$user, $entry, $debit, $credit] = $this->draftEntry();
        $entry->lines()->createMany([
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $debit->id, 'line_number' => 1, 'debit' => '1000.0000', 'credit' => '0.0000'],
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $credit->id, 'line_number' => 2, 'debit' => '0.0000', 'credit' => '1000.0000'],
        ]);

        $posted = app(PostJournalEntry::class)->handle($user, $entry);

        $this->assertSame('posted', $posted->status);
        $this->assertSame(1, $posted->number);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'journal_entry.posted', 'subject_id' => $entry->id]);
    }

    public function test_unbalanced_draft_is_rejected(): void
    {
        [$user, $entry, $debit, $credit] = $this->draftEntry();
        $entry->lines()->createMany([
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $debit->id, 'line_number' => 1, 'debit' => '1000.0000', 'credit' => '0.0000'],
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $credit->id, 'line_number' => 2, 'debit' => '0.0000', 'credit' => '999.0000'],
        ]);

        $this->expectException(ValidationException::class);
        app(PostJournalEntry::class)->handle($user, $entry);
    }

    public function test_posted_entry_can_be_reversed_once_and_open_period_can_close(): void
    {
        [$user, $entry, $debit, $credit] = $this->draftEntry();
        $entry->lines()->createMany([
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $debit->id, 'line_number' => 1, 'debit' => '250.0000', 'credit' => '0.0000'],
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $credit->id, 'line_number' => 2, 'debit' => '0.0000', 'credit' => '250.0000'],
        ]);
        $posted = app(PostJournalEntry::class)->handle($user, $entry);

        $reversal = app(ReverseJournalEntry::class)->handle($user, $posted, '2026-01-20', 'Corrección de prueba');
        $period = app(CloseAccountingPeriod::class)->handle($user, $posted->period);

        $this->assertSame('posted', $reversal->status);
        $this->assertSame($posted->id, $reversal->reversal_of_id);
        $this->assertSame('closed', $period->status);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'journal_entry.reversed', 'subject_id' => $posted->id]);
    }

    public function test_reports_include_only_posted_movements_and_their_balances(): void
    {
        [$user, $entry, $debit, $credit] = $this->draftEntry();
        $entry->lines()->createMany([
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $debit->id, 'line_number' => 1, 'debit' => '1000.0000', 'credit' => '0.0000'],
            ['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'account_id' => $credit->id, 'line_number' => 2, 'debit' => '0.0000', 'credit' => '1000.0000'],
        ]);
        session(['active_company_id' => $entry->company_id]);

        Livewire::actingAs($user)->test(Reports::class)->assertDontSee('Caja');
        app(PostJournalEntry::class)->handle($user, $entry);

        Livewire::actingAs($user)->test(Reports::class)->assertSee('Caja')->assertSee('1.000');
    }

    private function draftEntry(): array
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '12345', 'dv' => '1', 'taxpayer_type' => null]);
        $year = FiscalYear::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'year' => 2026, 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        $period = AccountingPeriod::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'fiscal_year_id' => $year->id, 'number' => 1, 'starts_on' => '2026-01-01', 'ends_on' => '2026-01-31']);
        $type = AccountType::query()->create(['code' => 'asset', 'name' => 'Activo', 'normal_balance' => 'debit', 'statement' => 'balance']);
        $debit = Account::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'account_type_id' => $type->id, 'code' => '1.1', 'name' => 'Caja']);
        $credit = Account::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'account_type_id' => $type->id, 'code' => '2.1', 'name' => 'Contrapartida']);
        $journal = Journal::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'code' => 'GEN', 'name' => 'General']);
        $entry = JournalEntry::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'journal_id' => $journal->id, 'accounting_period_id' => $period->id, 'entry_date' => '2026-01-15', 'description' => 'Prueba']);

        return [$user, $entry, $debit, $credit];
    }
}
