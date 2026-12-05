<?php

namespace App\Domain\Accounting\Actions;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateJournalEntry
{
    /** @param list<array{account_id:int,description:?string,debit:string,credit:string}> $lines */
    public function handle(User $actor, Company $company, AccountingPeriod $period, Journal $journal, string $date, string $description, array $lines): JournalEntry
    {
        if ($period->company_id !== $company->id || $journal->company_id !== $company->id || count($lines) < 2) {
            throw ValidationException::withMessages(['entry' => 'El período, diario y líneas deben pertenecer a la empresa.']);
        }
        $accountIds = collect($lines)->pluck('account_id')->unique();
        if (Account::query()->where('company_id', $company->id)->where('is_active', true)->where('is_postable', true)->whereIn('id', $accountIds)->count() !== $accountIds->count()) {
            throw ValidationException::withMessages(['lines' => 'Se seleccionaron cuentas inválidas.']);
        }

        return DB::transaction(function () use ($actor, $company, $period, $journal, $date, $description, $lines): JournalEntry {
            $entry = JournalEntry::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'journal_id' => $journal->id, 'accounting_period_id' => $period->id, 'entry_date' => $date, 'description' => $description, 'status' => 'draft']);
            foreach ($lines as $index => $line) {
                $entry->lines()->create([...$line, 'accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'line_number' => $index + 1]);
            }
            AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $actor->id, 'event_type' => 'journal_entry.created', 'subject_type' => JournalEntry::class, 'subject_id' => $entry->id, 'origin' => 'application', 'occurred_at' => now()]);

            return $entry;
        });
    }
}
