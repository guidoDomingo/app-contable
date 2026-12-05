<?php

namespace App\Livewire\Accounting;

use App\Models\Company;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Reports extends Component
{
    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        $this->from = now()->startOfYear()->toDateString();
        $this->to = now()->endOfYear()->toDateString();
    }

    public function render(): mixed
    {
        [$user, $company] = $this->context();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'reports.view'), 403);
        $this->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $base = JournalEntryLine::query()->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')->join('account_types', 'account_types.id', '=', 'accounts.account_type_id')->where('journal_entries.company_id', $company->id)->where('journal_entries.status', 'posted')->whereBetween('journal_entries.entry_date', [$this->from, $this->to]);
        $daily = (clone $base)->select(['journal_entries.entry_date', 'journal_entries.number', 'journal_entries.description as entry_description', 'accounts.code', 'accounts.name', 'journal_entry_lines.debit', 'journal_entry_lines.credit'])->orderBy('journal_entries.entry_date')->orderBy('journal_entries.number')->orderBy('journal_entry_lines.line_number')->get();
        $opening = JournalEntryLine::query()->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')->where('journal_entries.company_id', $company->id)->where('journal_entries.status', 'posted')->where('journal_entries.entry_date', '<', $this->from)->selectRaw('journal_entry_lines.account_id, SUM(journal_entry_lines.debit - journal_entry_lines.credit) as balance')->groupBy('journal_entry_lines.account_id')->pluck('balance', 'account_id');
        $balances = (clone $base)->select(['accounts.id', 'accounts.code', 'accounts.name', 'account_types.code as type_code', 'account_types.normal_balance', 'account_types.statement'])->selectRaw('SUM(journal_entry_lines.debit) as total_debit, SUM(journal_entry_lines.credit) as total_credit, SUM(journal_entry_lines.debit - journal_entry_lines.credit) as movement')->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'account_types.code', 'account_types.normal_balance', 'account_types.statement')->orderBy('accounts.code')->get()->map(function ($row) use ($opening) {
            $row->opening_balance = (string) ($opening[$row->id] ?? '0');
            $row->ending_balance = bcadd($row->opening_balance, (string) $row->movement, 4);

            return $row;
        });
        $balanceSheet = $balances->where('statement', 'balance')->groupBy('type_code')->map(fn ($rows): string => $rows->reduce(fn (string $total, $row): string => bcadd($total, $row->normal_balance === 'credit' ? bcmul($row->ending_balance, '-1', 4) : $row->ending_balance, 4), '0'));
        $incomeStatement = $balances->where('statement', 'income')->groupBy('type_code')->map(fn ($rows): string => $rows->reduce(fn (string $total, $row): string => bcadd($total, $row->normal_balance === 'credit' ? bcmul($row->ending_balance, '-1', 4) : $row->ending_balance, 4), '0'));
        $netIncome = bcsub((string) ($incomeStatement['revenue'] ?? '0'), (string) ($incomeStatement['expense'] ?? '0'), 4);
        $equationDifference = bcsub((string) ($balanceSheet['asset'] ?? '0'), bcadd((string) ($balanceSheet['liability'] ?? '0'), bcadd((string) ($balanceSheet['equity'] ?? '0'), $netIncome, 4), 4), 4);

        return view('livewire.accounting.reports', compact('company', 'daily', 'balances', 'balanceSheet', 'incomeStatement', 'netIncome', 'equationDifference'));
    }

    private function context(): array
    {
        /** @var User $user */ $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();

        return [$user, $company];
    }
}
