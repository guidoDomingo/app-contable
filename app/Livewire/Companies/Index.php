<?php

namespace App\Livewire\Companies;

use App\Domain\Companies\Actions\CreateCompany;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $legalName = '';

    public string $tradeName = '';

    public string $ruc = '';

    public string $dv = '';

    public string $taxpayerType = '';

    public function createCompany(CreateCompany $createCompany): void
    {
        $user = $this->user();
        $firmId = $this->activeFirmId($user);
        abort_unless($user->hasFirmPermission($firmId, 'companies.create'), 403);
        $validated = $this->validate([
            'legalName' => ['required', 'string', 'max:255'], 'tradeName' => ['nullable', 'string', 'max:255'],
            'ruc' => ['required', 'regex:/^[0-9]{3,20}$/', Rule::unique('companies')->where(fn ($query) => $query->where('accounting_firm_id', $firmId)->where('dv', $this->dv))],
            'dv' => ['required', 'regex:/^[0-9]{1,2}$/'], 'taxpayerType' => ['nullable', 'string', 'max:40'],
        ]);
        $company = $createCompany->handle($user, $firmId, ['legal_name' => $validated['legalName'], 'trade_name' => $validated['tradeName'] ?: null, 'ruc' => $validated['ruc'], 'dv' => $validated['dv'], 'taxpayer_type' => $validated['taxpayerType'] ?: null]);
        session(['active_company_id' => $company->getKey(), 'active_firm_id' => $firmId]);
        $this->reset(['legalName', 'tradeName', 'ruc', 'dv', 'taxpayerType']);
        session()->flash('status', 'Empresa creada correctamente.');
    }

    public function render(): mixed
    {
        $user = $this->user();
        $firmId = $this->activeFirmId($user);
        $companies = $user->companies()->where('companies.accounting_firm_id', $firmId)->orderBy('legal_name')->get();

        return view('livewire.companies.index', compact('companies'));
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function activeFirmId(User $user): int
    {
        $firmId = $user->firms()->wherePivot('status', 'active')->whereKey(session('active_firm_id'))->value('accounting_firms.id')
            ?? $user->firms()->wherePivot('status', 'active')->orderBy('accounting_firms.id')->value('accounting_firms.id');
        abort_if($firmId === null, 403);
        session(['active_firm_id' => $firmId]);

        return (int) $firmId;
    }
}
