<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Livewire\Imports\Index;
use App\Models\ImportBatch;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ImportDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_is_previewed_and_confirmed_as_draft_documents(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010005', 'dv' => '5', 'taxpayer_type' => null]);
        session(['active_company_id' => $company->id]);
        $csv = implode("\n", ['libro,tipo,ruc,dv,tercero,timbrado,numero,fecha,exenta,base_5,iva_5,base_10,iva_10', 'purchase,invoice,80055555,1,Proveedor SA,12345678,001-001-0000001,2026-10-22,0,0,0,100000,10000']);

        $component = Livewire::actingAs($user)->test(Index::class)->set('file', UploadedFile::fake()->createWithContent('compras.csv', $csv))->call('preview')->assertHasNoErrors();
        $batch = ImportBatch::query()->firstOrFail();
        $component->call('confirm', $batch->id)->assertHasNoErrors();

        $this->assertDatabaseHas('import_batches', ['id' => $batch->id, 'status' => 'confirmed', 'accepted_rows' => 1]);
        $this->assertDatabaseHas('tax_documents', ['company_id' => $company->id, 'status' => 'draft', 'total_amount' => 110000]);
    }

    public function test_the_same_file_cannot_be_imported_twice(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80010006', 'dv' => '6', 'taxpayer_type' => null]);
        session(['active_company_id' => $company->id]);
        $csv = "libro,tipo,ruc,dv,tercero,timbrado,numero,fecha,exenta,base_5,iva_5,base_10,iva_10\nsale,invoice,80055555,1,Cliente SA,12345678,001-001-0000002,2026-10-22,0,0,0,50000,5000";
        $component = Livewire::actingAs($user)->test(Index::class);
        $component->set('file', UploadedFile::fake()->createWithContent('ventas.csv', $csv))->call('preview')->assertHasNoErrors();
        $component->set('file', UploadedFile::fake()->createWithContent('ventas.csv', $csv))->call('preview')->assertHasErrors(['file']);

        $this->assertDatabaseCount('import_batches', 1);
    }
}
