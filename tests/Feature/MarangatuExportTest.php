<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Documents\Marangatu\Rg90Exporter;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\TaxDocument;
use App\Models\ThirdParty;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarangatuExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_the_official_rg90_purchase_column_order_and_gross_amounts(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80030002', 'dv' => '2', 'taxpayer_type' => 'IRE General']);
        $party = ThirdParty::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'type' => 'supplier', 'name' => 'Proveedor', 'ruc' => '80040002', 'dv' => '2']);
        TaxDocument::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'third_party_id' => $party->id, 'identification_type_code' => '11', 'book_type' => 'purchase', 'document_type' => 'invoice', 'marangatu_document_code' => '109', 'timbrado' => '12345678', 'document_number' => '001-001-0000001', 'issued_on' => '2026-10-22', 'operation_condition' => '1', 'imputes_vat' => true, 'imputes_ire' => true, 'imputes_irp_rsp' => false, 'not_imputed' => false, 'exempt_amount' => 50000, 'taxable_5_amount' => 200000, 'vat_5_amount' => 10000, 'taxable_10_amount' => 100000, 'vat_10_amount' => 10000, 'total_amount' => 370000, 'status' => 'confirmed', 'created_by' => $user->id]);

        $rows = app(Rg90Exporter::class)->rows($company, '2026-10-01', '2026-10-31');

        $this->assertSame(['2', '11', '80040002', '', '109', '22/10/2026', '12345678', '001-001-0000001', '110000', '210000', '50000', '370000', '1', 'N', 'S', 'S', 'N', 'N', '', ''], $rows->sole());
        $this->assertSame('80030002_REG_102026_C0001.csv', app(Rg90Exporter::class)->filename($company, '2026-10-01', 'c0001'));
    }
}
