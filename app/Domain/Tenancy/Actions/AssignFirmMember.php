<?php

namespace App\Domain\Tenancy\Actions;

use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\FirmMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AssignFirmMember
{
    public function handle(User $actor, User $member, int $firmId, Role $role, ?Company $company): FirmMembership
    {
        return DB::transaction(function () use ($actor, $member, $firmId, $role, $company): FirmMembership {
            $membership = FirmMembership::query()->updateOrCreate(
                ['accounting_firm_id' => $firmId, 'user_id' => $member->getKey()],
                ['status' => 'active', 'joined_at' => now()],
            );
            $membership->roles()->syncWithoutDetaching([$role->getKey()]);
            if ($company !== null) {
                CompanyMembership::query()->firstOrCreate(['accounting_firm_id' => $firmId, 'company_id' => $company->getKey(), 'user_id' => $member->getKey()]);
            }
            AuditEvent::query()->create(['accounting_firm_id' => $firmId, 'company_id' => $company?->getKey(), 'actor_user_id' => $actor->getKey(), 'event_type' => 'firm_member.assigned', 'subject_type' => User::class, 'subject_id' => $member->getKey(), 'origin' => 'application', 'metadata' => ['role' => $role->code], 'occurred_at' => now()]);

            return $membership;
        });
    }
}
