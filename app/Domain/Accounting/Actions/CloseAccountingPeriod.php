<?php

namespace App\Domain\Accounting\Actions;

use App\Models\AccountingPeriod;
use App\Models\AuditEvent;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseAccountingPeriod
{
    public function handle(User $actor, AccountingPeriod $period): AccountingPeriod
    {
        return DB::transaction(function () use ($actor, $period): AccountingPeriod {
            $period = AccountingPeriod::query()->lockForUpdate()->findOrFail($period->id);
            if ($period->status !== 'open' || JournalEntry::query()->where('accounting_period_id', $period->id)->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['period' => 'El período no está abierto o contiene asientos en borrador.']);
            }
            $period->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $actor->id]);
            AuditEvent::query()->create(['accounting_firm_id' => $period->accounting_firm_id, 'company_id' => $period->company_id, 'actor_user_id' => $actor->id, 'event_type' => 'accounting_period.closed', 'subject_type' => AccountingPeriod::class, 'subject_id' => $period->id, 'origin' => 'application', 'occurred_at' => now()]);

            return $period->refresh();
        });
    }
}
