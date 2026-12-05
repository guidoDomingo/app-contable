<?php

namespace App\Domain\Accounting\Actions;

use App\Models\AccountingPeriod;
use App\Models\AuditEvent;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReverseJournalEntry
{
    public function __construct(private PostJournalEntry $postJournalEntry) {}

    public function handle(User $actor, JournalEntry $source, string $date, string $reason): JournalEntry
    {
        return DB::transaction(function () use ($actor, $source, $date, $reason): JournalEntry {
            $source = JournalEntry::query()->with('lines')->lockForUpdate()->findOrFail($source->id);
            if ($source->status !== 'posted' || JournalEntry::query()->where('reversal_of_id', $source->id)->exists()) {
                throw ValidationException::withMessages(['entry' => 'El asiento no está publicado o ya fue reversado.']);
            }
            $period = AccountingPeriod::query()->where('company_id', $source->company_id)->where('status', 'open')->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->sole();
            $reversal = JournalEntry::query()->create(['accounting_firm_id' => $source->accounting_firm_id, 'company_id' => $source->company_id, 'journal_id' => $source->journal_id, 'accounting_period_id' => $period->id, 'entry_date' => $date, 'description' => 'Reversa: '.$source->description.' — '.$reason, 'status' => 'draft', 'currency_code' => $source->currency_code, 'reversal_of_id' => $source->id]);
            foreach ($source->lines as $line) {
                $reversal->lines()->create(['accounting_firm_id' => $source->accounting_firm_id, 'company_id' => $source->company_id, 'account_id' => $line->account_id, 'line_number' => $line->line_number, 'description' => $line->description, 'debit' => $line->credit, 'credit' => $line->debit]);
            }
            $reversal = $this->postJournalEntry->handle($actor, $reversal);
            AuditEvent::query()->create(['accounting_firm_id' => $source->accounting_firm_id, 'company_id' => $source->company_id, 'actor_user_id' => $actor->id, 'event_type' => 'journal_entry.reversed', 'subject_type' => JournalEntry::class, 'subject_id' => $source->id, 'origin' => 'application', 'reason' => $reason, 'metadata' => ['reversal_id' => $reversal->id], 'occurred_at' => now()]);

            return $reversal;
        });
    }
}
