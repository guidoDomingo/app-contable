<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Documents\Index;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_a_purchase_in_the_active_company_book(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010001', 'dv' => '1', 'taxpayer_type' => null]);

        session(['active_company_id' => $company->id]);
        Livewire::actingAs($user)->test(Index::class)
            ->set('partyName', 'Proveedor')->set('partyRuc', '80020002')->set('partyDv', '2')->set('timbrado', '12345678')
            ->set('documentNumber', '001-001-0000001')->set('taxable10Amount', '100000')->set('vat10Amount', '10000')->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('tax_documents', ['company_id' => $company->id, 'book_type' => 'purchase', 'total_amount' => 110000]);
    }
}
