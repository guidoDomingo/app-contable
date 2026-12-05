<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Tax\Index;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaxDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_tax_drafts_are_explicitly_unverified(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010003', 'dv' => '3', 'taxpayer_type' => null]);

        session(['active_company_id' => $company->id]);
        Livewire::actingAs($user)->test(Index::class)->set('formCode', '120')->call('generate')->assertHasNoErrors();

        $this->assertDatabaseHas('tax_form_versions', ['form_code' => '120', 'version' => '4', 'is_verified' => false]);
        $this->assertDatabaseHas('tax_returns', ['company_id' => $company->id, 'status' => 'draft_unverified']);
    }
}
