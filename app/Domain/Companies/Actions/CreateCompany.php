<?php

namespace App\Domain\Companies\Actions;

use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateCompany
{
    /** @param array{legal_name:string,trade_name:?string,ruc:string,dv:string,taxpayer_type:?string} $attributes */
    public function handle(User $creator, int $firmId, array $attributes): Company
    {
        return DB::transaction(function () use ($creator, $firmId, $attributes): Company {
            $company = Company::query()->create([...$attributes, 'accounting_firm_id' => $firmId, 'created_by' => $creator->getKey()]);
            CompanyMembership::query()->create(['accounting_firm_id' => $firmId, 'company_id' => $company->getKey(), 'user_id' => $creator->getKey()]);
            AuditEvent::query()->create(['accounting_firm_id' => $firmId, 'company_id' => $company->getKey(), 'actor_user_id' => $creator->getKey(), 'event_type' => 'company.created', 'subject_type' => Company::class, 'subject_id' => $company->getKey(), 'origin' => 'application', 'occurred_at' => now()]);

            return $company;
        });
    }
}
