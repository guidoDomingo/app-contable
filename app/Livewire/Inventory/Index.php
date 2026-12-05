<?php

namespace App\Livewire\Inventory;

use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\InventorySnapshot;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $snapshotDate = '';

    public string $description = '';

    public string $category = 'goods';

    public string $itemDescription = '';

    public string $quantity = '1';

    public string $unitValue = '0';

    public function mount(): void
    {
        $this->snapshotDate = now()->toDateString();
    }

    public function save(): void
    {
        [$user, $company] = $this->context('inventory.manage');
        $data = $this->validate(['snapshotDate' => ['required', 'date'], 'description' => ['required', 'string', 'max:255'], 'category' => ['required', Rule::in(['goods', 'asset', 'right', 'obligation'])], 'itemDescription' => ['required', 'string', 'max:255'], 'quantity' => ['required', 'numeric', 'gt:0'], 'unitValue' => ['required', 'numeric', 'min:0']]);
        DB::transaction(function () use ($user, $company, $data): void {
            $snapshot = InventorySnapshot::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'snapshot_date' => $data['snapshotDate'], 'description' => $data['description']]);
            $snapshot->lines()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'category' => $data['category'], 'description' => $data['itemDescription'], 'quantity' => $data['quantity'], 'unit_value' => $data['unitValue'], 'total_value' => bcmul((string) $data['quantity'], (string) $data['unitValue'], 4)]);
            AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $user->id, 'event_type' => 'inventory.created', 'subject_type' => InventorySnapshot::class, 'subject_id' => $snapshot->id, 'origin' => 'application', 'occurred_at' => now()]);
        });
        $this->reset(['description', 'itemDescription', 'quantity', 'unitValue']);
        session()->flash('message', 'Corte de inventario creado.');
    }

    public function approve(int $snapshotId): void
    {
        [$user, $company] = $this->context('inventory.manage');
        $snapshot = InventorySnapshot::query()->where('company_id', $company->id)->whereKey($snapshotId)->where('status', 'draft')->firstOrFail();
        $snapshot->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
    }

    public function render(): mixed
    {
        [, $company] = $this->context('reports.view');
        $snapshots = InventorySnapshot::query()->with('lines')->where('company_id', $company->id)->latest('snapshot_date')->get();

        return view('livewire.inventory.index', compact('company', 'snapshots'));
    }

    /** @return array{User, Company} */
    private function context(string $permission): array
    {
        /** @var User $user */
        $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, $permission), 403);

        return [$user, $company];
    }
}
