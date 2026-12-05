<?php

namespace Tests\Feature\Accounting;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AccountingAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_accounting_routes_redirect_unauthenticated_users_to_login(): void
    {
        foreach (['accounting.setup', 'accounting.entries', 'accounting.reports'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_user_cannot_use_another_tenants_active_company(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $otherOwner = User::factory()->create();
        app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Propio']);
        $otherFirm = app(CreateAccountingFirm::class)->handle($otherOwner, ['legal_name' => 'Ajeno']);
        $otherCompany = app(CreateCompany::class)->handle($otherOwner, $otherFirm->id, ['legal_name' => 'Ajena', 'trade_name' => null, 'ruc' => '9000001', 'dv' => '1', 'taxpayer_type' => null]);

        $this->actingAs($user)->withSession(['active_company_id' => $otherCompany->id])->get(route('accounting.entries'))->assertNotFound();
    }
}
