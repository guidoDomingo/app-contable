<?php

namespace App\Livewire\Accounting;

use App\Models\Account;
use App\Models\AccountType;
use App\Models\Company;
use App\Models\CompanyAccountingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Accounts extends Component
{
    public string $code = '';

    public string $name = '';

    public string $accountTypeId = '';

    public string $parentId = '';

    public bool $isPostable = true;

    public array $settings = [];

    public function save(): void
    {
        [, $company] = $this->context();
        $data = $this->validate(['code' => ['required', 'string', 'max:40', Rule::unique('accounts', 'code')->where('company_id', $company->id)], 'name' => ['required', 'string', 'max:255'], 'accountTypeId' => ['required', 'integer', 'exists:account_types,id'], 'parentId' => ['nullable', 'integer'], 'isPostable' => ['boolean']]);
        $parent = $data['parentId'] ? Account::query()->where('company_id', $company->id)->findOrFail($data['parentId']) : null;
        Account::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'account_type_id' => $data['accountTypeId'], 'parent_id' => $parent?->id, 'code' => $data['code'], 'name' => $data['name'], 'is_postable' => $data['isPostable'], 'is_active' => true]);
        $this->reset(['code', 'name', 'accountTypeId', 'parentId']);
        $this->isPostable = true;
    }

    public function toggle(int $accountId): void
    {
        [, $company] = $this->context();
        $account = Account::query()->where('company_id', $company->id)->findOrFail($accountId);
        $account->update(['is_active' => ! $account->is_active]);
    }

    public function saveSettings(): void
    {
        [, $company] = $this->context();
        $fields = ['purchase_expense_account_id', 'purchase_vat_account_id', 'purchase_payable_account_id', 'sale_receivable_account_id', 'sale_revenue_account_id', 'sale_vat_account_id'];
        $rules = collect($fields)->mapWithKeys(fn (string $field): array => ['settings.'.$field => ['required', 'integer']])->all();
        $this->validate($rules);
        $ids = collect($fields)->map(fn (string $field): int => (int) $this->settings[$field]);
        abort_unless(Account::query()->where('company_id', $company->id)->whereIn('id', $ids)->where('is_active', true)->where('is_postable', true)->count() === $ids->unique()->count(), 422);
        CompanyAccountingSetting::query()->updateOrCreate(['company_id' => $company->id], ['accounting_firm_id' => $company->accounting_firm_id, ...$ids->mapWithKeys(fn (int $id, int $index): array => [$fields[$index] => $id])->all()]);
        session()->flash('status', 'Configuración contable guardada.');
    }

    public function render(): mixed
    {
        [, $company] = $this->context();
        $accounts = Account::query()->with('type')->where('company_id', $company->id)->orderBy('code')->get();
        $types = AccountType::query()->orderBy('code')->get();
        $setting = CompanyAccountingSetting::query()->where('company_id', $company->id)->first();
        if ($this->settings === [] && $setting !== null) {
            $this->settings = $setting->only(['purchase_expense_account_id', 'purchase_vat_account_id', 'purchase_payable_account_id', 'sale_receivable_account_id', 'sale_revenue_account_id', 'sale_vat_account_id']);
        }

        return view('livewire.accounting.accounts', compact('company', 'accounts', 'types'));
    }

    /** @return array{User, Company} */
    private function context(): array
    {
        /** @var User $user */
        $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->firstOrFail();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'accounting.configure'), 403);

        return [$user, $company];
    }
}
