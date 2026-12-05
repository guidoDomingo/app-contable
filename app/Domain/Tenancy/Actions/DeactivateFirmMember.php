<?php

namespace App\Domain\Tenancy\Actions;

use App\Models\AuditEvent;
use App\Models\FirmMembership;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class DeactivateFirmMember
{
    public function handle(User $actor, User $member, int $firmId): void
    {
        DB::transaction(function () use ($actor, $member, $firmId): void {
            if ($actor->is($member)) {
                throw new AuthorizationException('No puedes desactivar tu propio acceso.');
            }

            $membership = FirmMembership::query()->where('accounting_firm_id', $firmId)->where('user_id', $member->getKey())->lockForUpdate()->firstOrFail();
            if ($membership->roles()->where('code', 'owner')->exists()) {
                throw new AuthorizationException('El propietario no puede ser desactivado.');
            }

            $membership->update(['status' => 'inactive']);
            AuditEvent::query()->create(['accounting_firm_id' => $firmId, 'actor_user_id' => $actor->getKey(), 'event_type' => 'firm_member.deactivated', 'subject_type' => User::class, 'subject_id' => $member->getKey(), 'origin' => 'application', 'occurred_at' => now()]);
        });
    }
}
