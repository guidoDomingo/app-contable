<?php

namespace App\Domain\Accounting\Actions;

use App\Models\Company;
use App\Models\FiscalYear;
use App\Models\User;

class OpenFiscalYear
{
    public function __construct(private InitializeCompanyAccounting $initializeCompanyAccounting) {}

    public function handle(User $actor, Company $company, int $year): FiscalYear
    {
        return $this->initializeCompanyAccounting->handle($actor, $company, $year);
    }
}
