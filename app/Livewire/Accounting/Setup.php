<?php

namespace App\Livewire\Accounting;

use App\Domain\Accounting\Actions\CloseAccountingPeriod;
use App\Domain\Accounting\Actions\CloseFiscalYear;
use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Company;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Setup extends Component
{
    public int $year;

    public string $retainedEarningsAccountId = '';

    public function mount(): void
    {
        $this->year = (int) now()->format('Y');
    }

    public function initialize(InitializeCompanyAccounting $action): void
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'accounting.configure'), 403);
        $this->validate(['year' => ['required', 'integer', 'min:2000', 'max:2100']]);
        $action->handle($user, $company, $this->year);
        session()->flash('status', 'Configuración contable inicializada.');
    }

    public function render(): mixed
    {
        [, $company] = $this->context();
        $years = FiscalYear::query()->where('company_id', $company->id)->orderByDesc('year')->get();
        $periods = AccountingPeriod::query()->where('company_id', $company->id)->orderByDesc('starts_on')->get();

        $equityAccounts = Account::query()->where('company_id', $company->id)->whereHas('type', fn ($query) => $query->where('code', 'equity'))->where('is_active', true)->where('is_postable', true)->orderBy('code')->get();

        return view('livewire.accounting.setup', compact('company', 'years', 'periods', 'equityAccounts'));
    }

    public function closePeriod(int $periodId, CloseAccountingPeriod $action): void
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'periods.close'), 403);
        $action->handle($user, AccountingPeriod::query()->where('company_id', $company->id)->findOrFail($periodId));
        session()->flash('status', 'Período cerrado correctamente.');
    }

    public function closeYear(int $fiscalYearId, CloseFiscalYear $action): void
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'periods.close'), 403);
        $this->validate(['retainedEarningsAccountId' => ['required', 'integer']]);
        $year = FiscalYear::query()->where('company_id', $company->id)->findOrFail($fiscalYearId);
        $account = Account::query()->where('company_id', $company->id)->findOrFail((int) $this->retainedEarningsAccountId);
        $action->handle($user, $year, $account);
        session()->flash('status', 'Ejercicio cerrado y resultado transferido.');
    }

    private function context(): array
    {
        /** @var User $user */ $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();

        return [$user, $company];
    }
}
