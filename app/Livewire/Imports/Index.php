<?php

namespace App\Livewire\Imports;

use App\Domain\Documents\Actions\CreateTaxDocument;
use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\ImportBatch;
use App\Models\TaxDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    public ?UploadedFile $file = null;

    public function preview(): void
    {
        [$user, $company] = $this->context('documents.manage');
        $this->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv,txt', 'max:5120']]);
        if (! $this->file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => 'Seleccione un archivo CSV válido.']);
        }

        $path = $this->file->getRealPath();
        $hash = hash_file('sha256', $path);
        if (ImportBatch::query()->where('company_id', $company->id)->where('type', 'tax_documents')->where('file_hash', $hash)->exists()) {
            throw ValidationException::withMessages(['file' => 'Este archivo ya fue procesado para la empresa activa.']);
        }

        [$rows, $rejected] = $this->readCsv($path);
        DB::transaction(function () use ($user, $company, $hash, $rows, $rejected): void {
            $batch = ImportBatch::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'type' => 'tax_documents', 'original_name' => $this->file?->getClientOriginalName() ?? 'import.csv', 'file_hash' => $hash, 'status' => 'preview', 'total_rows' => count($rows), 'accepted_rows' => count($rows) - $rejected, 'rejected_rows' => $rejected, 'created_by' => $user->id]);
            foreach ($rows as $index => $row) {
                $batch->rows()->create(['row_number' => $index + 2, 'payload' => $row['payload'], 'status' => $row['error'] === null ? 'valid' : 'rejected', 'error_message' => $row['error']]);
            }
        });
        $this->reset('file');
        session()->flash('message', 'Archivo validado. Revise las filas antes de confirmar.');
    }

    public function confirm(int $batchId, CreateTaxDocument $action): void
    {
        [$user, $company] = $this->context('documents.manage');
        DB::transaction(function () use ($user, $company, $batchId, $action): void {
            $batch = ImportBatch::query()->with('rows')->where('company_id', $company->id)->whereKey($batchId)->where('status', 'preview')->lockForUpdate()->firstOrFail();
            foreach ($batch->rows->where('status', 'valid') as $row) {
                $data = $row->payload;
                $document = $action->handle($user, $company, [
                    'party_name' => $data['party_name'], 'party_ruc' => $data['ruc'], 'party_dv' => $data['dv'],
                    'book_type' => $data['book_type'], 'document_type' => $data['document_type'], 'marangatu_document_code' => $data['marangatu_document_code'],
                    'timbrado' => $data['timbrado'], 'document_number' => $data['document_number'], 'issued_on' => $data['issued_on'],
                    'exempt_amount' => $data['exempt'], 'taxable_5_amount' => $data['taxable_5'], 'vat_5_amount' => $data['vat_5'],
                    'taxable_10_amount' => $data['taxable_10'], 'vat_10_amount' => $data['vat_10'], 'operation_condition' => $data['operation_condition'],
                    'imputes_vat' => $data['imputes_vat'] === 'S', 'imputes_ire' => $data['imputes_ire'] === 'S', 'imputes_irp_rsp' => $data['imputes_irp_rsp'] === 'S',
                    'not_imputed' => $data['not_imputed'] === 'S', 'vat_credit_eligible' => $data['vat_credit_eligible'] === 'S',
                    'ire_deductible_percentage' => $data['ire_deductible_percentage'], 'associated_document_number' => $data['associated_document_number'],
                    'associated_timbrado' => $data['associated_timbrado'], 'review_notes' => '', 'source_type' => 'csv', 'status' => 'draft',
                ]);
                $row->update(['status' => 'imported', 'result_type' => TaxDocument::class, 'result_id' => $document->id]);
            }
            $batch->update(['status' => 'confirmed', 'confirmed_at' => now()]);
            AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $user->id, 'event_type' => 'import.confirmed', 'subject_type' => ImportBatch::class, 'subject_id' => $batch->id, 'origin' => 'application', 'metadata' => ['accepted_rows' => $batch->accepted_rows, 'rejected_rows' => $batch->rejected_rows], 'occurred_at' => now()]);
        });
        session()->flash('message', 'Importación confirmada como borradores.');
    }

    public function render(): mixed
    {
        [, $company] = $this->context('documents.manage');
        $batches = ImportBatch::query()->with('rows')->where('company_id', $company->id)->latest()->limit(20)->get();

        return view('livewire.imports.index', compact('company', 'batches'));
    }

    /** @return array{list<array{payload: array<string, string>, error: ?string}>, int} */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'No se pudo leer el archivo.']);
        }
        $legacyHeaders = ['libro', 'tipo', 'ruc', 'dv', 'tercero', 'timbrado', 'numero', 'fecha', 'exenta', 'base_5', 'iva_5', 'base_10', 'iva_10'];
        $extendedHeaders = [...$legacyHeaders, 'codigo_rg90', 'condicion', 'imputa_iva', 'imputa_ire', 'imputa_irp', 'no_imputa', 'comprobante_asociado', 'timbrado_asociado', 'credito_iva', 'porcentaje_deducible_ire'];
        $headers = fgetcsv($handle, 0, ',');
        $normalizedHeaders = $headers === false ? [] : array_map(fn ($value): string => mb_strtolower(trim((string) $value)), $headers);
        if (! in_array($normalizedHeaders, [$legacyHeaders, $extendedHeaders], true)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'Las columnas no coinciden con la plantilla requerida.']);
        }
        $isExtended = $normalizedHeaders === $extendedHeaders;
        $rows = [];
        $rejected = 0;
        while (($values = fgetcsv($handle, 0, ',')) !== false) {
            if (count($values) !== count($normalizedHeaders)) {
                $rows[] = ['payload' => [], 'error' => 'Cantidad de columnas inválida.'];
                $rejected++;

                continue;
            }
            $raw = array_combine($normalizedHeaders, array_map(fn ($value): string => trim((string) $value), $values));
            $payload = ['book_type' => $raw['libro'], 'document_type' => $raw['tipo'], 'ruc' => $raw['ruc'], 'dv' => $raw['dv'], 'party_name' => $raw['tercero'], 'timbrado' => $raw['timbrado'], 'document_number' => $raw['numero'], 'issued_on' => $raw['fecha'], 'exempt' => $raw['exenta'], 'taxable_5' => $raw['base_5'], 'vat_5' => $raw['iva_5'], 'taxable_10' => $raw['base_10'], 'vat_10' => $raw['iva_10'], 'marangatu_document_code' => $isExtended ? $raw['codigo_rg90'] : $this->documentCode($raw['tipo']), 'operation_condition' => $isExtended ? $raw['condicion'] : '1', 'imputes_vat' => $isExtended ? $raw['imputa_iva'] : 'S', 'imputes_ire' => $isExtended ? $raw['imputa_ire'] : 'S', 'imputes_irp_rsp' => $isExtended ? $raw['imputa_irp'] : 'N', 'not_imputed' => $isExtended ? $raw['no_imputa'] : 'N', 'associated_document_number' => $isExtended ? $raw['comprobante_asociado'] : '', 'associated_timbrado' => $isExtended ? $raw['timbrado_asociado'] : '', 'vat_credit_eligible' => $isExtended ? $raw['credito_iva'] : 'S', 'ire_deductible_percentage' => $isExtended ? $raw['porcentaje_deducible_ire'] : '100'];
            $error = $this->rowError($payload);
            $rows[] = ['payload' => $payload, 'error' => $error];
            $rejected += $error === null ? 0 : 1;
        }
        fclose($handle);

        return [$rows, $rejected];
    }

    /** @param array<string, string> $row */
    private function rowError(array $row): ?string
    {
        if (! in_array($row['book_type'], ['purchase', 'sale'], true) || ! in_array($row['document_type'], ['invoice', 'credit_note', 'debit_note', 'receipt', 'self_invoice', 'register_ticket'], true)) {
            return 'Libro o tipo de comprobante inválido.';
        }
        $date = date_create_from_format('Y-m-d', $row['issued_on']);
        if ($row['party_name'] === '' || $row['document_number'] === '' || $date === false || $date->format('Y-m-d') !== $row['issued_on']) {
            return 'Tercero, número o fecha inválidos.';
        }
        foreach (['exempt', 'taxable_5', 'vat_5', 'taxable_10', 'vat_10'] as $field) {
            if (! is_numeric($row[$field]) || bccomp($row[$field], '0', 4) < 0) {
                return 'Los importes deben ser números no negativos.';
            }
        }

        if (! in_array($row['operation_condition'], ['1', '2'], true) || ! in_array($row['marangatu_document_code'], ['101', '102', '103', '104', '105', '106', '107', '108', '109', '110', '111', '112'], true)) {
            return 'Código RG 90 o condición de operación inválida.';
        }
        foreach (['imputes_vat', 'imputes_ire', 'imputes_irp_rsp', 'not_imputed', 'vat_credit_eligible'] as $field) {
            if (! in_array($row[$field], ['S', 'N'], true)) {
                return 'Las imputaciones deben indicarse con S o N.';
            }
        }
        if ($row['imputes_vat'] === 'N' && $row['imputes_ire'] === 'N' && $row['imputes_irp_rsp'] === 'N') {
            return 'El comprobante debe imputarse al menos a una obligación.';
        }
        if (in_array($row['marangatu_document_code'], ['110', '111'], true) && ($row['associated_document_number'] === '' || $row['associated_timbrado'] === '')) {
            return 'La nota requiere comprobante y timbrado asociados.';
        }
        if (! is_numeric($row['ire_deductible_percentage']) || bccomp($row['ire_deductible_percentage'], '0', 2) < 0 || bccomp($row['ire_deductible_percentage'], '100', 2) > 0) {
            return 'El porcentaje deducible IRE debe estar entre 0 y 100.';
        }

        return null;
    }

    private function documentCode(string $type): string
    {
        return match ($type) {
            'self_invoice' => '101',
            'credit_note' => '110',
            'debit_note' => '111',
            'register_ticket' => '112',
            default => '109',
        };
    }

    /** @return array{User, Company} */
    private function context(string $permission): array
    {
        /** @var User $user */
        $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, $permission), 403);

        return [$user, $company];
    }
}
