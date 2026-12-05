<?php

namespace App\Livewire\Documents;

use App\Domain\Accounting\Actions\GenerateDocumentJournalEntry;
use App\Domain\Documents\Actions\CreateTaxDocument;
use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\TaxDocument;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $bookType = 'purchase';

    public string $partyName = '';

    public string $partyRuc = '';

    public string $partyDv = '';

    public string $identificationTypeCode = '11';

    public string $documentType = 'invoice';

    public string $marangatuDocumentCode = '109';

    public string $timbrado = '';

    public string $documentNumber = '';

    public string $issuedOn = '';

    public string $exemptAmount = '0';

    public string $taxable5Amount = '0';

    public string $vat5Amount = '0';

    public string $taxable10Amount = '0';

    public string $vat10Amount = '0';

    public string $operationCondition = '1';

    public bool $imputesVat = true;

    public bool $imputesIre = true;

    public bool $imputesIrpRsp = false;

    public bool $notImputed = false;

    public bool $vatCreditEligible = true;

    public string $ireDeductiblePercentage = '100';

    public string $associatedDocumentNumber = '';

    public string $associatedTimbrado = '';

    public string $reviewNotes = '';

    public string $currencyCode = 'PYG';

    public string $exchangeRate = '1';

    public string $cancellationReason = '';

    public function mount(): void
    {
        $this->issuedOn = now()->toDateString();
    }

    public function save(CreateTaxDocument $action): void
    {
        [$user, $company] = $this->context('documents.manage');
        $data = $this->validate([
            'bookType' => ['required', Rule::in(['purchase', 'sale'])],
            'partyName' => ['required', 'string', 'max:255'],
            'partyRuc' => ['nullable', 'string', 'max:20'],
            'partyDv' => ['nullable', 'string', 'max:2'],
            'identificationTypeCode' => ['required', Rule::in(['11', '12', '13', '14', '15', '16', '17'])],
            'marangatuDocumentCode' => ['required', Rule::in(['101', '102', '103', '104', '105', '106', '107', '108', '109', '110', '111', '112'])],
            'timbrado' => ['nullable', 'string', 'max:20'],
            'documentNumber' => ['required', 'string', 'max:30'],
            'issuedOn' => ['required', 'date'],
            'exemptAmount' => ['required', 'numeric', 'min:0'],
            'taxable5Amount' => ['required', 'numeric', 'min:0'],
            'vat5Amount' => ['required', 'numeric', 'min:0'],
            'taxable10Amount' => ['required', 'numeric', 'min:0'],
            'vat10Amount' => ['required', 'numeric', 'min:0'],
            'operationCondition' => ['required', Rule::in(['1', '2'])],
            'imputesVat' => ['boolean'],
            'imputesIre' => ['boolean'],
            'imputesIrpRsp' => ['boolean'],
            'notImputed' => ['boolean'],
            'vatCreditEligible' => ['boolean'],
            'ireDeductiblePercentage' => ['required', 'numeric', 'between:0,100'],
            'associatedDocumentNumber' => ['nullable', 'string', 'max:20'],
            'associatedTimbrado' => ['nullable', 'string', 'max:8'],
            'reviewNotes' => ['nullable', 'string', 'max:1000'],
            'currencyCode' => ['required', Rule::in(['PYG', 'USD', 'EUR', 'BRL', 'ARS'])],
            'exchangeRate' => ['required', 'numeric', 'gt:0'],
        ]);

        $action->handle($user, $company, [
            'party_name' => $data['partyName'], 'party_ruc' => $data['partyRuc'], 'party_dv' => $data['partyDv'], 'identification_type_code' => $data['identificationTypeCode'],
            'book_type' => $data['bookType'], 'document_type' => $this->documentType($data['marangatuDocumentCode']), 'marangatu_document_code' => $data['marangatuDocumentCode'],
            'timbrado' => $data['timbrado'], 'document_number' => $data['documentNumber'], 'issued_on' => $data['issuedOn'],
            'exempt_amount' => $data['exemptAmount'], 'taxable_5_amount' => $data['taxable5Amount'], 'vat_5_amount' => $data['vat5Amount'],
            'taxable_10_amount' => $data['taxable10Amount'], 'vat_10_amount' => $data['vat10Amount'], 'operation_condition' => $data['operationCondition'],
            'imputes_vat' => $data['imputesVat'], 'imputes_ire' => $data['imputesIre'], 'imputes_irp_rsp' => $data['imputesIrpRsp'], 'not_imputed' => $data['notImputed'],
            'vat_credit_eligible' => $data['vatCreditEligible'], 'ire_deductible_percentage' => $data['ireDeductiblePercentage'],
            'associated_document_number' => $data['associatedDocumentNumber'], 'associated_timbrado' => $data['associatedTimbrado'], 'review_notes' => $data['reviewNotes'],
            'currency_code' => $data['currencyCode'], 'exchange_rate' => $data['exchangeRate'], 'source_type' => 'manual', 'status' => 'draft',
        ]);

        $this->reset(['partyName', 'partyRuc', 'partyDv', 'timbrado', 'documentNumber', 'exemptAmount', 'taxable5Amount', 'vat5Amount', 'taxable10Amount', 'vat10Amount', 'associatedDocumentNumber', 'associatedTimbrado', 'reviewNotes']);
        $this->issuedOn = now()->toDateString();
        session()->flash('message', 'Comprobante registrado.');
    }

    public function confirm(int $documentId): void
    {
        [$user, $company] = $this->context('documents.manage');
        $document = TaxDocument::query()->where('company_id', $company->id)->whereKey($documentId)->where('status', 'draft')->firstOrFail();
        $document->update(['status' => 'confirmed']);
        AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $user->id, 'event_type' => 'tax_document.confirmed', 'subject_type' => TaxDocument::class, 'subject_id' => $document->id, 'origin' => 'application', 'occurred_at' => now()]);
    }

    public function generateEntry(int $documentId, GenerateDocumentJournalEntry $action): void
    {
        [$user, $company] = $this->context('documents.manage');
        $document = TaxDocument::query()->where('company_id', $company->id)->findOrFail($documentId);
        $entry = $action->handle($user, $document);
        session()->flash('message', 'Propuesta de asiento #'.$entry->id.' creada como borrador.');
    }

    public function cancel(int $documentId): void
    {
        [$user, $company] = $this->context('documents.manage');
        $this->validate(['cancellationReason' => ['required', 'string', 'min:5', 'max:500']]);
        $document = TaxDocument::query()->where('company_id', $company->id)->whereIn('status', ['draft', 'confirmed'])->findOrFail($documentId);
        abort_if($document->journal_entry_id !== null, 422, 'Revierta primero el asiento relacionado antes de anular el comprobante.');
        $document->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'review_notes' => trim(($document->review_notes ? $document->review_notes."\n" : '').'Anulación: '.$this->cancellationReason)]);
        AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $user->id, 'event_type' => 'tax_document.cancelled', 'subject_type' => TaxDocument::class, 'subject_id' => $document->id, 'origin' => 'application', 'reason' => $this->cancellationReason, 'occurred_at' => now()]);
        $this->reset('cancellationReason');
        session()->flash('message', 'Comprobante anulado con trazabilidad.');
    }

    public function render(): mixed
    {
        [, $company] = $this->context('reports.view');
        $documents = TaxDocument::query()->with('thirdParty')->where('company_id', $company->id)->latest('issued_on')->latest('id')->limit(100)->get();

        return view('livewire.documents.index', compact('company', 'documents'));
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

    private function documentType(string $code): string
    {
        return match ($code) {
            '101' => 'self_invoice',
            '110' => 'credit_note',
            '111' => 'debit_note',
            '112' => 'register_ticket',
            default => 'invoice',
        };
    }
}
