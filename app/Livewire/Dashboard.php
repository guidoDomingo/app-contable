<?php

namespace App\Livewire;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function selectCompany(int $companyId): void
    {
        $userId = Auth::id();
        $company = Company::query()
            ->whereKey($companyId)
            ->whereHas('users', fn ($query) => $query->where('users.id', $userId))
            ->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $userId)->where('status', 'active'))
            ->firstOrFail();
        session(['active_company_id' => $company->getKey(), 'active_firm_id' => $company->accounting_firm_id]);
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->redirectRoute('login');
    }

    public function render(): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $companies = $user->companies()
            ->where('companies.status', 'active')
            ->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->getKey())->where('status', 'active'))
            ->orderBy('legal_name')->get();
        $activeCompany = $companies->firstWhere('id', session('active_company_id'));

        return view('livewire.dashboard', compact('companies', 'activeCompany'));
    }
}
