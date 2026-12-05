<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_require_authentication(): void
    {
        $this->get(route('accounting.reports'))->assertRedirect(route('login'));
    }

    public function test_user_cannot_view_an_unassigned_company_report(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($owner, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($owner, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010004', 'dv' => '4', 'taxpayer_type' => null]);

        $this->actingAs($outsider)->withSession(['active_company_id' => $company->id])->get(route('accounting.reports'))->assertNotFound();
    }
}
