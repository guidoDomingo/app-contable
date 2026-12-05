<?php

namespace App\Domain\Tenancy\Actions;

use App\Models\AccountingFirm;
use App\Models\AuditEvent;
use App\Models\FirmMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateAccountingFirm
{
    /** @param array{legal_name:string, trade_name?:?string, ruc?:?string, dv?:?string} $attributes */
    public function handle(User $owner, array $attributes): AccountingFirm
    {
        return DB::transaction(function () use ($owner, $attributes): AccountingFirm {
            $firm = AccountingFirm::query()->create([...$attributes, 'created_by' => $owner->getKey()]);
            $membership = FirmMembership::query()->create(['accounting_firm_id' => $firm->getKey(), 'user_id' => $owner->getKey(), 'status' => 'active', 'joined_at' => now()]);
            $membership->roles()->attach(Role::query()->where('code', 'owner')->sole());
            AuditEvent::query()->create(['accounting_firm_id' => $firm->getKey(), 'actor_user_id' => $owner->getKey(), 'event_type' => 'accounting_firm.created', 'subject_type' => AccountingFirm::class, 'subject_id' => $firm->getKey(), 'origin' => 'application', 'occurred_at' => now()]);

            return $firm;
        });
    }
}
