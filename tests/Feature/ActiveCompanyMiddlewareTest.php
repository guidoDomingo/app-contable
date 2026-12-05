<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveCompanyMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_selects_the_first_authorized_company_automatically(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010008', 'dv' => '8', 'taxpayer_type' => null]);

        $this->actingAs($user)->get(route('accounting.entries'))->assertOk();
        $this->assertSame($company->id, session('active_company_id'));
    }

    public function test_it_redirects_to_dashboard_when_user_has_no_company(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('accounting.entries'))->assertRedirect(route('dashboard'))->assertSessionHas('status');
    }

    public function test_it_rejects_another_tenants_company_session(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($owner, ['legal_name' => 'Estudio A']);
        $company = app(CreateCompany::class)->handle($owner, $firm->id, ['legal_name' => 'Empresa A', 'trade_name' => null, 'ruc' => '80010009', 'dv' => '9', 'taxpayer_type' => null]);
        $otherFirm = app(CreateAccountingFirm::class)->handle($otherOwner, ['legal_name' => 'Estudio B']);
        $otherCompany = app(CreateCompany::class)->handle($otherOwner, $otherFirm->id, ['legal_name' => 'Empresa B', 'trade_name' => null, 'ruc' => '80010010', 'dv' => '0', 'taxpayer_type' => null]);

        $this->actingAs($owner)->withSession(['active_company_id' => $otherCompany->id])->get(route('accounting.entries'))->assertNotFound();
        $this->assertNotSame($company->id, session('active_company_id'));
    }
}
