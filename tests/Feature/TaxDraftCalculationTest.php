<?php

namespace Tests\Feature;

use App\Domain\Accounting\Actions\CreateJournalEntry;
use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Accounting\Actions\PostJournalEntry;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tax\TaxDraftCalculator;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Journal;
use App\Models\TaxDocument;
use App\Models\ThirdParty;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxDraftCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_501_reproduces_the_official_version_two_example(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa SIMPLE', 'trade_name' => null, 'ruc' => '80030003', 'dv' => '3', 'taxpayer_type' => 'IRE SIMPLE']);
        app(InitializeCompanyAccounting::class)->handle($user, $company, 2026);
        $accounts = Account::query()->where('company_id', $company->id)->whereIn('code', ['1.1.01', '4.1.01', '5.1.01'])->pluck('id', 'code');
        $period = AccountingPeriod::query()->where('company_id', $company->id)->where('number', 1)->sole();
        $journal = Journal::query()->where('company_id', $company->id)->sole();
        $sale = app(CreateJournalEntry::class)->handle($user, $company, $period, $journal, '2026-01-10', 'Ingreso', [['account_id' => $accounts['1.1.01'], 'description' => null, 'debit' => '800000000', 'credit' => '0'], ['account_id' => $accounts['4.1.01'], 'description' => null, 'debit' => '0', 'credit' => '800000000']]);
        app(PostJournalEntry::class)->handle($user, $sale);
        $expense = app(CreateJournalEntry::class)->handle($user, $company, $period, $journal, '2026-01-11', 'Egreso', [['account_id' => $accounts['5.1.01'], 'description' => null, 'debit' => '30000', 'credit' => '0'], ['account_id' => $accounts['1.1.01'], 'description' => null, 'debit' => '0', 'credit' => '30000']]);
        app(PostJournalEntry::class)->handle($user, $expense);

        $values = app(TaxDraftCalculator::class)->calculate('501', $company, '2026-01-01', '2026-12-31');

        $this->assertSame('799970000.0000', $values['real_net_income'][1]);
        $this->assertSame('240000000.0000', $values['presumed_net_income'][1]);
        $this->assertSame('240000000.0000', $values['taxable_income'][1]);
        $this->assertSame('800000000', $values['box_10'][1]);
        $this->assertSame('30000.0000', $values['box_11'][1]);
        $this->assertSame('799970000.0000', $values['box_12'][1]);
        $this->assertSame('800000000', $values['box_13'][1]);
        $this->assertSame('240000000.0000', $values['box_14'][1]);
        $this->assertSame('240000000.0000', $values['box_21'][1]);
        $this->assertSame('24000000.0000', $values['box_22'][1]);
    }

    public function test_form_120_maps_confirmed_documents_to_core_official_boxes(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa IVA', 'trade_name' => null, 'ruc' => '80030004', 'dv' => '4', 'taxpayer_type' => 'IRE General']);
        $customer = ThirdParty::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'type' => 'customer', 'name' => 'Cliente', 'ruc' => '80050001', 'dv' => '1']);
        $supplier = ThirdParty::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'type' => 'supplier', 'name' => 'Proveedor', 'ruc' => '80050002', 'dv' => '2']);
        $base = ['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'document_type' => 'invoice', 'marangatu_document_code' => '109', 'timbrado' => '12345678', 'document_number' => '001-001-0000001', 'issued_on' => '2026-01-10', 'exempt_amount' => 0, 'status' => 'confirmed', 'created_by' => $user->id];
        TaxDocument::query()->create([...$base, 'third_party_id' => $customer->id, 'book_type' => 'sale', 'taxable_5_amount' => 200000, 'vat_5_amount' => 10000, 'taxable_10_amount' => 1000000, 'vat_10_amount' => 100000, 'total_amount' => 1310000]);
        TaxDocument::query()->create([...$base, 'third_party_id' => $supplier->id, 'book_type' => 'purchase', 'document_number' => '001-001-0000002', 'taxable_5_amount' => 0, 'vat_5_amount' => 0, 'taxable_10_amount' => 500000, 'vat_10_amount' => 50000, 'total_amount' => 550000, 'imputes_vat' => true, 'vat_credit_eligible' => true]);
        TaxDocument::query()->create([...$base, 'third_party_id' => $supplier->id, 'book_type' => 'purchase', 'document_number' => '001-001-0000003', 'taxable_5_amount' => 0, 'vat_5_amount' => 0, 'taxable_10_amount' => 200000, 'vat_10_amount' => 20000, 'total_amount' => 220000, 'imputes_vat' => true, 'vat_credit_eligible' => false]);

        $values = app(TaxDraftCalculator::class)->calculate('120', $company, '2026-01-01', '2026-01-31');

        $this->assertSame('1000000', $values['box_10'][1]);
        $this->assertSame('100000', $values['box_22'][1]);
        $this->assertSame('200000', $values['box_151'][1]);
        $this->assertSame('10000', $values['box_157'][1]);
        $this->assertSame('50000.0000', $values['box_43'][1]);
        $this->assertSame('110000.0000', $values['box_44'][1]);
        $this->assertSame('50000.0000', $values['box_45'][1]);
        $this->assertSame('60000.0000', $values['box_48'][1]);
        $this->assertSame('60000.0000', $values['box_50'][1]);
    }
}
