<?php

namespace App\Domain\Accounting\Actions;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Company;
use App\Models\CompanyAccountingSetting;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\TaxDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateDocumentJournalEntry
{
    public function __construct(private CreateJournalEntry $createJournalEntry) {}

    public function handle(User $actor, TaxDocument $document): JournalEntry
    {
        return DB::transaction(function () use ($actor, $document): JournalEntry {
            $document = TaxDocument::query()->lockForUpdate()->findOrFail($document->id);
            if ($document->status !== 'confirmed' || $document->journal_entry_id !== null) {
                throw ValidationException::withMessages(['document' => 'El comprobante debe estar confirmado y sin asiento asociado.']);
            }
            $settings = CompanyAccountingSetting::query()->where('company_id', $document->company_id)->first();
            if ($settings === null) {
                throw ValidationException::withMessages(['settings' => 'Configure las cuentas automáticas de la empresa.']);
            }
            $accountIds = $document->book_type === 'purchase'
                ? [$settings->purchase_expense_account_id, $settings->purchase_vat_account_id, $settings->purchase_payable_account_id]
                : [$settings->sale_receivable_account_id, $settings->sale_revenue_account_id, $settings->sale_vat_account_id];
            if (collect($accountIds)->contains(null) || Account::query()->where('company_id', $document->company_id)->whereIn('id', $accountIds)->where('is_active', true)->where('is_postable', true)->count() !== 3) {
                throw ValidationException::withMessages(['settings' => 'Las cuentas configuradas deben ser imputables, activas y pertenecer a la empresa.']);
            }
            $period = AccountingPeriod::query()->where('company_id', $document->company_id)->where('status', 'open')->whereDate('starts_on', '<=', $document->issued_on)->whereDate('ends_on', '>=', $document->issued_on)->sole();
            $journal = Journal::query()->where('company_id', $document->company_id)->where('code', 'GEN')->sole();
            $base = bcadd((string) $document->exempt_amount, bcadd((string) $document->taxable_5_amount, (string) $document->taxable_10_amount, 4), 4);
            $vat = bcadd((string) $document->vat_5_amount, (string) $document->vat_10_amount, 4);
            $isCreditNote = $document->document_type === 'credit_note';
            $normalLines = $document->book_type === 'purchase'
                ? [[$accountIds[0], $base, '0'], [$accountIds[1], $vat, '0'], [$accountIds[2], '0', (string) $document->total_amount]]
                : [[$accountIds[0], (string) $document->total_amount, '0'], [$accountIds[1], '0', $base], [$accountIds[2], '0', $vat]];
            $lines = collect($normalLines)->filter(fn (array $line): bool => bccomp($line[1], '0', 4) !== 0 || bccomp($line[2], '0', 4) !== 0)->map(fn (array $line): array => ['account_id' => (int) $line[0], 'description' => null, 'debit' => $isCreditNote ? $line[2] : $line[1], 'credit' => $isCreditNote ? $line[1] : $line[2]])->values()->all();
            $company = Company::query()->findOrFail($document->company_id);
            $entry = $this->createJournalEntry->handle($actor, $company, $period, $journal, $document->issued_on->toDateString(), 'Comprobante '.$document->document_number, $lines);
            $document->update(['journal_entry_id' => $entry->id]);

            return $entry;
        });
    }
}
