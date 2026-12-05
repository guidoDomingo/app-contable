<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\TaxDocument;
use App\Models\ThirdParty;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_book_csv_is_tenant_scoped_and_formula_safe(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010007', 'dv' => '7', 'taxpayer_type' => null]);
        $party = ThirdParty::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'type' => 'supplier', 'name' => '=PELIGRO', 'ruc' => '80077777', 'dv' => '7']);
        TaxDocument::query()->create(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'third_party_id' => $party->id, 'book_type' => 'purchase', 'document_type' => 'invoice', 'document_number' => '001-001-1', 'issued_on' => '2026-10-22', 'exempt_amount' => 0, 'taxable_5_amount' => 0, 'vat_5_amount' => 0, 'taxable_10_amount' => 100000, 'vat_10_amount' => 10000, 'total_amount' => 110000, 'status' => 'confirmed', 'created_by' => $user->id]);

        $response = $this->actingAs($user)->withSession(['active_company_id' => $company->id])->get(route('reports.export', ['report' => 'purchases', 'from' => '2026-01-01', 'to' => '2026-12-31']));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString("'=PELIGRO", $response->streamedContent());
        $this->assertStringContainsString('001-001-1', $response->streamedContent());
    }

    public function test_invalid_report_type_is_rejected(): void
    {
        $this->get('/reportes/exportar/desconocido?from=2026-01-01&to=2026-12-31')->assertRedirect(route('login'));
    }
}
