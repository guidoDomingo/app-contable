<?php

namespace App\Domain\Accounting\Actions;

use App\Models\Account;
use App\Models\AuditEvent;
use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseFiscalYear
{
    public function __construct(private PostJournalEntry $postJournalEntry) {}

    public function handle(User $actor, FiscalYear $fiscalYear, Account $retainedEarningsAccount): JournalEntry
    {
        return DB::transaction(function () use ($actor, $fiscalYear, $retainedEarningsAccount): JournalEntry {
            $fiscalYear = FiscalYear::query()->with('periods')->lockForUpdate()->findOrFail($fiscalYear->id);
            if ($fiscalYear->status !== 'open' || $retainedEarningsAccount->company_id !== $fiscalYear->company_id || ! $retainedEarningsAccount->is_active || ! $retainedEarningsAccount->is_postable || ! $retainedEarningsAccount->type()->where('code', 'equity')->exists()) {
                throw ValidationException::withMessages(['fiscal_year' => 'El ejercicio o la cuenta de resultados acumulados no es válido.']);
            }
            if (JournalEntry::query()->where('company_id', $fiscalYear->company_id)->whereIn('accounting_period_id', $fiscalYear->periods->pluck('id'))->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['fiscal_year' => 'No puede cerrar un ejercicio con asientos en borrador.']);
            }
            $balances = JournalEntryLine::query()->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')->join('account_types', 'account_types.id', '=', 'accounts.account_type_id')->where('journal_entries.company_id', $fiscalYear->company_id)->where('journal_entries.status', 'posted')->whereBetween('journal_entries.entry_date', [$fiscalYear->starts_on, $fiscalYear->ends_on])->where('account_types.statement', 'income')->groupBy('accounts.id')->selectRaw('accounts.id, SUM(journal_entry_lines.debit - journal_entry_lines.credit) as balance')->get();
            if ($balances->isEmpty()) {
                throw ValidationException::withMessages(['fiscal_year' => 'El ejercicio no tiene resultados para cerrar.']);
            }
            $period = $fiscalYear->periods->sortByDesc('number')->firstOrFail();
            abort_unless($period->status === 'open', 422);
            $journal = Journal::query()->where('company_id', $fiscalYear->company_id)->where('code', 'GEN')->lockForUpdate()->sole();
            $entry = JournalEntry::query()->create(['accounting_firm_id' => $fiscalYear->accounting_firm_id, 'company_id' => $fiscalYear->company_id, 'journal_id' => $journal->id, 'accounting_period_id' => $period->id, 'entry_date' => $fiscalYear->ends_on, 'description' => 'Cierre del ejercicio '.$fiscalYear->year, 'status' => 'draft']);
            $net = '0.0000';
            foreach ($balances as $index => $balance) {
                $amount = (string) $balance->balance;
                $net = bcadd($net, $amount, 4);
                $entry->lines()->create(['accounting_firm_id' => $fiscalYear->accounting_firm_id, 'company_id' => $fiscalYear->company_id, 'account_id' => $balance->id, 'line_number' => $index + 1, 'description' => 'Cancelación de resultado', 'debit' => bccomp($amount, '0', 4) < 0 ? bcmul($amount, '-1', 4) : '0', 'credit' => bccomp($amount, '0', 4) > 0 ? $amount : '0']);
            }
            if (bccomp($net, '0', 4) !== 0) {
                $entry->lines()->create(['accounting_firm_id' => $fiscalYear->accounting_firm_id, 'company_id' => $fiscalYear->company_id, 'account_id' => $retainedEarningsAccount->id, 'line_number' => $balances->count() + 1, 'description' => 'Resultado acumulado', 'debit' => bccomp($net, '0', 4) > 0 ? $net : '0', 'credit' => bccomp($net, '0', 4) < 0 ? bcmul($net, '-1', 4) : '0']);
            }
            $entry = $this->postJournalEntry->handle($actor, $entry);
            $fiscalYear->periods()->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $actor->id]);
            $fiscalYear->update(['status' => 'closed']);
            AuditEvent::query()->create(['accounting_firm_id' => $fiscalYear->accounting_firm_id, 'company_id' => $fiscalYear->company_id, 'actor_user_id' => $actor->id, 'event_type' => 'fiscal_year.closed', 'subject_type' => FiscalYear::class, 'subject_id' => $fiscalYear->id, 'origin' => 'application', 'metadata' => ['journal_entry_id' => $entry->id, 'retained_earnings_account_id' => $retainedEarningsAccount->id], 'occurred_at' => now()]);

            return $entry;
        });
    }
}
