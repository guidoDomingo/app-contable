<?php

namespace App\Domain\Accounting\Actions;

use App\Models\AuditEvent;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostJournalEntry
{
    public function handle(User $actor, JournalEntry $entry): JournalEntry
    {
        return DB::transaction(function () use ($actor, $entry): JournalEntry {
            $entry = JournalEntry::query()->with(['period', 'lines'])->lockForUpdate()->findOrFail($entry->getKey());
            if ($entry->status !== 'draft' || $entry->period->status !== 'open' || $entry->lines->count() < 2) {
                throw ValidationException::withMessages(['entry' => 'El asiento no puede contabilizarse en su estado actual.']);
            }
            if ($entry->entry_date->lt($entry->period->starts_on) || $entry->entry_date->gt($entry->period->ends_on)) {
                throw ValidationException::withMessages(['entry_date' => 'La fecha no pertenece al período abierto.']);
            }
            $debit = $entry->lines->reduce(fn (string $sum, $line): string => bcadd($sum, $line->debit, 4), '0.0000');
            $credit = $entry->lines->reduce(fn (string $sum, $line): string => bcadd($sum, $line->credit, 4), '0.0000');
            $invalidSides = $entry->lines()->where(function ($query): void {
                $query->where(fn ($line) => $line->where('debit', '>', 0)->where('credit', '>', 0))
                    ->orWhere(fn ($line) => $line->where('debit', '=', 0)->where('credit', '=', 0));
            })->exists();
            if (bccomp($debit, '0.0000', 4) <= 0 || bccomp($debit, $credit, 4) !== 0 || $invalidSides) {
                throw ValidationException::withMessages(['lines' => 'El total Debe debe ser igual al Haber y cada línea debe tener un solo lado.']);
            }
            $invalidAccounts = $entry->lines()->whereHas('account', fn ($query) => $query->where('company_id', '!=', $entry->company_id)->orWhere('is_postable', false)->orWhere('is_active', false))->exists();
            if ($invalidAccounts) {
                throw ValidationException::withMessages(['lines' => 'Todas las cuentas deben ser imputables, activas y pertenecer a la empresa.']);
            }
            $journal = Journal::query()->lockForUpdate()->findOrFail($entry->journal_id);
            $number = $journal->next_number;
            $journal->increment('next_number');
            $entry->update(['number' => $number, 'status' => 'posted', 'posted_at' => now(), 'posted_by' => $actor->getKey()]);
            AuditEvent::query()->create(['accounting_firm_id' => $entry->accounting_firm_id, 'company_id' => $entry->company_id, 'actor_user_id' => $actor->getKey(), 'event_type' => 'journal_entry.posted', 'subject_type' => JournalEntry::class, 'subject_id' => $entry->getKey(), 'origin' => 'application', 'metadata' => ['number' => $number], 'occurred_at' => now()]);

            return $entry->refresh();
        });
    }
}
