<?php

namespace Tests\Feature;

use App\Domain\Accounting\Actions\GenerateDocumentJournalEntry;
use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\Account;
use App\Models\CompanyAccountingSetting;
use App\Models\TaxDocument;
use App\Models\ThirdParty;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentAccountingTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_confirmed_purchase_generates_a_balanced_draft_entry(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80100002', 'dv' => '2', 'taxpayer_type' => null]);
        app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);
        $accounts = Account::query()->where('company_id', $company->id)->pluck('id', 'code');
        CompanyAccountingSetting::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'purchase_expense_account_id' => $accounts['5.1.01'], 'purchase_vat_account_id' => $accounts['1.1.04'], 'purchase_payable_account_id' => $accounts['2.1.01'], 'sale_receivable_account_id' => $accounts['1.1.03'], 'sale_revenue_account_id' => $accounts['4.1.01'], 'sale_vat_account_id' => $accounts['2.1.02']]);
        $party = ThirdParty::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'name' => 'Proveedor', 'type' => 'supplier']);
        $document = TaxDocument::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'third_party_id' => $party->id, 'book_type' => 'purchase', 'document_type' => 'invoice', 'document_number' => '001', 'issued_on' => '2026-10-22', 'taxable_10_amount' => 100000, 'vat_10_amount' => 10000, 'total_amount' => 110000, 'status' => 'confirmed', 'created_by' => $user->id]);

        $entry = app(GenerateDocumentJournalEntry::class)->handle($user, $document);
        $this->assertSame('draft', $entry->status);
        $this->assertEquals(110000, $entry->lines()->sum('debit'));
        $this->assertEquals(110000, $entry->lines()->sum('credit'));
        $this->assertSame($entry->id, $document->fresh()->journal_entry_id);
    }
}
