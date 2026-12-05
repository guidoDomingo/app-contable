<?php

namespace App\Livewire\Accounting;

use App\Domain\Accounting\Actions\CreateJournalEntry;
use App\Domain\Accounting\Actions\PostJournalEntry;
use App\Domain\Accounting\Actions\ReverseJournalEntry;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Company;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class JournalEntries extends Component
{
    public string $entryDate = '';

    public string $description = '';

    public string $reversalDate = '';

    public string $reversalReason = '';

    public array $lines = [['account_id' => '', 'description' => '', 'debit' => '0', 'credit' => '0'], ['account_id' => '', 'description' => '', 'debit' => '0', 'credit' => '0']];

    public function mount(): void
    {
        $this->entryDate = now()->toDateString();
        $this->reversalDate = now()->toDateString();
    }

    public function addLine(): void
    {
        $this->lines[] = ['account_id' => '', 'description' => '', 'debit' => '0', 'credit' => '0'];
    }

    public function save(CreateJournalEntry $action): void
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'entries.create'), 403);
        $data = $this->validate(['entryDate' => ['required', 'date'], 'description' => ['required', 'string', 'max:255'], 'lines' => ['required', 'array', 'min:2'], 'lines.*.account_id' => ['required', 'integer'], 'lines.*.description' => ['nullable', 'string', 'max:255'], 'lines.*.debit' => ['required', 'decimal:0,4', 'min:0'], 'lines.*.credit' => ['required', 'decimal:0,4', 'min:0']]);
        $period = AccountingPeriod::query()->where('company_id', $company->id)->where('status', 'open')->whereDate('starts_on', '<=', $data['entryDate'])->whereDate('ends_on', '>=', $data['entryDate'])->sole();
        $journal = Journal::query()->where('company_id', $company->id)->where('code', 'GEN')->sole();
        $entry = $action->handle($user, $company, $period, $journal, $data['entryDate'], $data['description'], array_map(fn ($line) => ['account_id' => (int) $line['account_id'], 'description' => $line['description'] ?: null, 'debit' => $line['debit'], 'credit' => $line['credit']], $data['lines']));
        session()->flash('status', "Borrador #{$entry->id} guardado.");
        $this->reset(['description']);
        $this->lines = [['account_id' => '', 'description' => '', 'debit' => '0', 'credit' => '0'], ['account_id' => '', 'description' => '', 'debit' => '0', 'credit' => '0']];
    }

    public function post(int $entryId, PostJournalEntry $action): void
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'entries.post'), 403);
        $entry = JournalEntry::query()->where('company_id', $company->id)->findOrFail($entryId);
        $action->handle($user, $entry);
        session()->flash('status', 'Asiento contabilizado.');
    }

    public function render(): mixed
    {
        [, $company] = $this->context();
        $accounts = Account::query()->where('company_id', $company->id)->where('is_active', true)->where('is_postable', true)->orderBy('code')->get();
        $entries = JournalEntry::query()->with('lines')->where('company_id', $company->id)->orderByDesc('entry_date')->orderByDesc('id')->limit(50)->get();

        return view('livewire.accounting.journal-entries', compact('company', 'accounts', 'entries'));
    }

    public function reverse(int $entryId, ReverseJournalEntry $action): void
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'entries.reverse'), 403);
        $this->validate(['reversalDate' => ['required', 'date'], 'reversalReason' => ['required', 'string', 'min:5', 'max:255']]);
        $entry = JournalEntry::query()->where('company_id', $company->id)->findOrFail($entryId);
        $action->handle($user, $entry, $this->reversalDate, $this->reversalReason);
        $this->reset('reversalReason');
        session()->flash('status', 'Asiento reversado.');
    }

    private function context(): array
    {
        /** @var User $user */ $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();

        return [$user, $company];
    }
}
