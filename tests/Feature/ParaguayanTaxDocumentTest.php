<?php

namespace Tests\Feature;

use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Documents\Actions\CreateTaxDocument;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ParaguayanTaxDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_note_requires_and_stores_the_associated_document(): void
    {
        [$user, $company] = $this->context();
        $attributes = $this->attributes(['marangatu_document_code' => '110', 'document_type' => 'credit_note']);

        try {
            app(CreateTaxDocument::class)->handle($user, $company, $attributes);
            $this->fail('La nota sin comprobante asociado fue aceptada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('associated_document_number', $exception->errors());
        }

        $document = app(CreateTaxDocument::class)->handle($user, $company, [...$attributes, 'associated_document_number' => '001-001-0000009', 'associated_timbrado' => '87654321']);

        $this->assertSame('110', $document->marangatu_document_code);
        $this->assertSame('001-001-0000009', $document->associated_document_number);
        $this->assertSame('87654321', $document->associated_timbrado);
    }

    /** @return array{User, Company} */
    private function context(): array
    {
        $this->seed(AuthorizationSeeder::class);
        $user = User::factory()->create();
        $firm = app(CreateAccountingFirm::class)->handle($user, ['legal_name' => 'Estudio']);
        $company = app(CreateCompany::class)->handle($user, $firm->id, ['legal_name' => 'Empresa', 'trade_name' => null, 'ruc' => '80030001', 'dv' => '1', 'taxpayer_type' => 'IRE General']);

        return [$user, $company];
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function attributes(array $overrides = []): array
    {
        return [...[
            'party_name' => 'Proveedor', 'party_ruc' => '80040001', 'party_dv' => '1', 'book_type' => 'purchase', 'document_type' => 'invoice',
            'marangatu_document_code' => '109', 'timbrado' => '12345678', 'document_number' => '001-001-0000001', 'issued_on' => '2026-10-22',
            'exempt_amount' => '0', 'taxable_5_amount' => '0', 'vat_5_amount' => '0', 'taxable_10_amount' => '100000', 'vat_10_amount' => '10000',
            'operation_condition' => '1', 'imputes_vat' => true, 'imputes_ire' => true, 'imputes_irp_rsp' => false, 'not_imputed' => false,
            'vat_credit_eligible' => true, 'ire_deductible_percentage' => '100', 'associated_document_number' => '', 'associated_timbrado' => '',
            'review_notes' => '', 'source_type' => 'manual', 'status' => 'draft',
        ], ...$overrides];
    }
}
