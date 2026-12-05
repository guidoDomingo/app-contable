<?php

namespace App\Domain\Documents\Actions;

use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\TaxDocument;
use App\Models\ThirdParty;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTaxDocument
{
    /** @param array<string, mixed> $data */
    public function handle(User $actor, Company $company, array $data): TaxDocument
    {
        $this->validate($data);

        return DB::transaction(function () use ($actor, $company, $data): TaxDocument {
            $party = ThirdParty::query()->firstOrCreate(
                ['company_id' => $company->id, 'ruc' => $data['party_ruc'] ?: null, 'dv' => $data['party_dv'] ?: null],
                ['accounting_firm_id' => $company->accounting_firm_id, 'type' => $data['book_type'] === 'purchase' ? 'supplier' : 'customer', 'name' => $data['party_name']],
            );
            $total = collect(['exempt_amount', 'taxable_5_amount', 'vat_5_amount', 'taxable_10_amount', 'vat_10_amount'])
                ->reduce(fn (string $sum, string $field): string => bcadd($sum, (string) $data[$field], 4), '0.0000');
            $document = TaxDocument::query()->create([
                'accounting_firm_id' => $company->accounting_firm_id,
                'company_id' => $company->id,
                'third_party_id' => $party->id,
                'identification_type_code' => $data['identification_type_code'] ?? '11',
                'book_type' => $data['book_type'],
                'document_type' => $data['document_type'],
                'marangatu_document_code' => $data['marangatu_document_code'],
                'timbrado' => $data['timbrado'] ?: null,
                'document_number' => $data['document_number'],
                'issued_on' => $data['issued_on'],
                'currency_code' => $data['currency_code'] ?? 'PYG',
                'operation_condition' => $data['operation_condition'] ?? '1',
                'exchange_rate' => $data['exchange_rate'] ?? '1',
                'imputes_vat' => $data['imputes_vat'] ?? true,
                'imputes_ire' => $data['imputes_ire'] ?? true,
                'imputes_irp_rsp' => $data['imputes_irp_rsp'] ?? false,
                'not_imputed' => $data['not_imputed'] ?? false,
                'vat_credit_eligible' => $data['vat_credit_eligible'] ?? true,
                'ire_deductible_percentage' => $data['ire_deductible_percentage'] ?? '100',
                'associated_document_number' => $data['associated_document_number'] ?: null,
                'associated_timbrado' => $data['associated_timbrado'] ?: null,
                'source_type' => $data['source_type'] ?? 'manual',
                'review_notes' => $data['review_notes'] ?: null,
                'exempt_amount' => $data['exempt_amount'],
                'taxable_5_amount' => $data['taxable_5_amount'],
                'vat_5_amount' => $data['vat_5_amount'],
                'taxable_10_amount' => $data['taxable_10_amount'],
                'vat_10_amount' => $data['vat_10_amount'],
                'total_amount' => $total,
                'status' => $data['status'] ?? 'draft',
                'created_by' => $actor->id,
            ]);
            AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $actor->id, 'event_type' => 'tax_document.created', 'subject_type' => TaxDocument::class, 'subject_id' => $document->id, 'origin' => $data['source_type'] ?? 'application', 'occurred_at' => now()]);

            return $document;
        });
    }

    /** @param array<string, mixed> $data */
    private function validate(array $data): void
    {
        $errors = [];
        $documentCode = (string) ($data['marangatu_document_code'] ?? '');
        $documentNumber = (string) ($data['document_number'] ?? '');
        $timbrado = (string) ($data['timbrado'] ?? '');
        $isAssociatedDocument = in_array($documentCode, ['110', '111'], true);

        if (! in_array($data['book_type'] ?? null, ['purchase', 'sale'], true)) {
            $errors['book_type'] = 'El libro debe ser compras o ventas.';
        }
        if (! in_array($documentCode, ['101', '102', '103', '104', '105', '106', '107', '108', '109', '110', '111', '112'], true)) {
            $errors['marangatu_document_code'] = 'Seleccione un tipo de comprobante admitido por RG 90.';
        }
        if (in_array($documentCode, ['101', '104', '107'], true) && ($data['book_type'] ?? null) !== 'purchase') {
            $errors['marangatu_document_code'] = 'Este tipo de comprobante corresponde únicamente al registro de compras.';
        }
        if ($documentCode !== '107' && preg_match('/^\d{8}$/', $timbrado) !== 1) {
            $errors['timbrado'] = 'El timbrado debe contener exactamente 8 dígitos.';
        }
        if (! in_array($documentCode, ['106', '107', '112'], true) && preg_match('/^\d{3}-\d{3}-\d{7}$/', $documentNumber) !== 1) {
            $errors['document_number'] = 'El número debe respetar el formato 001-001-0000001.';
        }
        if ($isAssociatedDocument && (preg_match('/^\d{3}-\d{3}-\d{7}$/', (string) ($data['associated_document_number'] ?? '')) !== 1 || preg_match('/^\d{8}$/', (string) ($data['associated_timbrado'] ?? '')) !== 1)) {
            $errors['associated_document_number'] = 'Las notas de crédito y débito requieren comprobante y timbrado asociados válidos.';
        }
        $imputesTax = (bool) ($data['imputes_vat'] ?? false) || (bool) ($data['imputes_ire'] ?? false) || (bool) ($data['imputes_irp_rsp'] ?? false);
        if (! $imputesTax) {
            $errors['imputes_vat'] = 'El comprobante debe imputarse al menos a una obligación tributaria.';
        }
        if (($data['not_imputed'] ?? false) && ! $imputesTax) {
            $errors['not_imputed'] = 'La porción no imputada requiere además una obligación activa.';
        }
        foreach (['exempt_amount', 'taxable_5_amount', 'vat_5_amount', 'taxable_10_amount', 'vat_10_amount'] as $field) {
            if (! is_numeric($data[$field] ?? null) || bccomp((string) $data[$field], '0', 4) < 0) {
                $errors[$field] = 'Los importes deben ser números no negativos.';
            }
        }
        $percentage = (string) ($data['ire_deductible_percentage'] ?? '100');
        if (! is_numeric($percentage) || bccomp($percentage, '0', 2) < 0 || bccomp($percentage, '100', 2) > 0) {
            $errors['ire_deductible_percentage'] = 'El porcentaje deducible debe estar entre 0 y 100.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
