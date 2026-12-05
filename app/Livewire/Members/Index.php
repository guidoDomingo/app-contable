<?php

namespace App\Livewire\Members;

use App\Domain\Tenancy\Actions\AssignFirmMember;
use App\Domain\Tenancy\Actions\DeactivateFirmMember;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $email = '';

    public string $roleCode = 'accountant';

    public string $companyId = '';

    public function assign(AssignFirmMember $action): void
    {
        $actor = $this->user();
        $firmId = $this->activeFirmId($actor);
        abort_unless($actor->hasFirmPermission($firmId, 'members.manage'), 403);
        $data = $this->validate(['email' => ['required', 'email', 'exists:users,email'], 'roleCode' => ['required', Rule::in(['admin', 'accountant', 'assistant', 'auditor', 'client'])], 'companyId' => ['nullable', 'integer']]);
        $member = User::query()->where('email', mb_strtolower($data['email']))->sole();
        $role = Role::query()->where('code', $data['roleCode'])->sole();
        $company = $data['companyId'] === '' ? null : Company::query()->where('accounting_firm_id', $firmId)->findOrFail((int) $data['companyId']);
        $action->handle($actor, $member, $firmId, $role, $company);
        $this->reset(['email', 'companyId']);
        session()->flash('status', 'Miembro asignado correctamente.');
    }

    public function deactivate(int $memberId, DeactivateFirmMember $action): void
    {
        $actor = $this->user();
        $firmId = $this->activeFirmId($actor);
        abort_unless($actor->hasFirmPermission($firmId, 'members.manage'), 403);
        $member = User::query()->whereHas('firms', fn ($query) => $query->where('accounting_firms.id', $firmId))->findOrFail($memberId);
        $action->handle($actor, $member, $firmId);
        session()->flash('status', 'Acceso del miembro desactivado.');
    }

    public function render(): mixed
    {
        $user = $this->user();
        $firmId = $this->activeFirmId($user);
        abort_unless($user->hasFirmPermission($firmId, 'members.manage'), 403);
        $members = User::query()->whereHas('firms', fn ($query) => $query->where('accounting_firms.id', $firmId))->with(['firms' => fn ($query) => $query->where('accounting_firms.id', $firmId)])->orderBy('name')->get();
        $companies = Company::query()->where('accounting_firm_id', $firmId)->orderBy('legal_name')->get();

        return view('livewire.members.index', compact('members', 'companies'));
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function activeFirmId(User $user): int
    {
        $firmId = $user->firms()->wherePivot('status', 'active')->whereKey(session('active_firm_id'))->value('accounting_firms.id') ?? $user->firms()->wherePivot('status', 'active')->orderBy('accounting_firms.id')->value('accounting_firms.id');
        abort_if($firmId === null, 403);
        session(['active_firm_id' => $firmId]);

        return (int) $firmId;
    }
}
