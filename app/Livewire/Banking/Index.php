<?php

namespace App\Livewire\Banking;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\JournalEntryLine;
use App\Models\Reconciliation;
use App\Models\ReconciliationMatch;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $bankName = '';

    public string $accountNumber = '';

    public string $ledgerAccountId = '';

    public string $openingBalance = '0';

    public string $bankAccountId = '';

    public string $transactionDate = '';

    public string $reference = '';

    public string $description = '';

    public string $amount = '0';

    /** @var array<int, string> */
    public array $matchLineIds = [];

    public function mount(): void
    {
        $this->transactionDate = now()->toDateString();
    }

    public function createAccount(): void
    {
        [, $company] = $this->context('banking.manage');
        $data = $this->validate(['bankName' => ['required', 'string', 'max:255'], 'accountNumber' => ['required', 'string', 'max:40'], 'ledgerAccountId' => ['required', 'integer'], 'openingBalance' => ['required', 'numeric']]);
        $ledger = Account::query()->where('company_id', $company->id)->whereKey($data['ledgerAccountId'])->where('is_postable', true)->firstOrFail();
        BankAccount::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'account_id' => $ledger->id, 'bank_name' => $data['bankName'], 'account_number_masked' => $data['accountNumber'], 'opening_balance' => $data['openingBalance']]);
        $this->reset(['bankName', 'accountNumber', 'ledgerAccountId', 'openingBalance']);
    }

    public function addTransaction(): void
    {
        [, $company] = $this->context('banking.manage');
        $data = $this->validate(['bankAccountId' => ['required', 'integer'], 'transactionDate' => ['required', 'date'], 'reference' => ['nullable', 'string', 'max:255'], 'description' => ['required', 'string', 'max:255'], 'amount' => ['required', 'numeric', 'not_in:0']]);
        $account = BankAccount::query()->where('company_id', $company->id)->whereKey($data['bankAccountId'])->firstOrFail();
        BankTransaction::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'bank_account_id' => $account->id, 'transaction_date' => $data['transactionDate'], 'reference' => $data['reference'] ?: null, 'description' => $data['description'], 'amount' => $data['amount']]);
        $this->reset(['reference', 'description', 'amount']);
    }

    public function reconcile(int $transactionId): void
    {
        [$user, $company] = $this->context('banking.manage');
        $lineId = (int) ($this->matchLineIds[$transactionId] ?? 0);
        DB::transaction(function () use ($user, $company, $transactionId, $lineId): void {
            $transaction = BankTransaction::query()->with('bankAccount')->where('company_id', $company->id)->whereKey($transactionId)->where('status', 'pending')->lockForUpdate()->firstOrFail();
            $line = JournalEntryLine::query()->where('company_id', $company->id)->where('account_id', $transaction->bankAccount->account_id)->whereKey($lineId)->whereHas('entry', fn ($query) => $query->where('status', 'posted'))->firstOrFail();
            $ledgerAmount = bcsub((string) $line->debit, (string) $line->credit, 4);
            if (bccomp(ltrim($ledgerAmount, '-'), ltrim((string) $transaction->amount, '-'), 4) !== 0) {
                throw ValidationException::withMessages(['matchLineIds.'.$transactionId => 'El importe bancario no coincide con la línea contable.']);
            }
            $reconciliation = Reconciliation::query()->firstOrCreate(['bank_account_id' => $transaction->bank_account_id, 'statement_date' => $transaction->transaction_date], ['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'statement_balance' => $transaction->bankAccount->opening_balance]);
            ReconciliationMatch::query()->create(['reconciliation_id' => $reconciliation->id, 'bank_transaction_id' => $transaction->id, 'journal_entry_line_id' => $line->id, 'matched_amount' => $transaction->amount]);
            $transaction->update(['status' => 'reconciled']);
            $reconciliation->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        });
    }

    public function render(): mixed
    {
        [, $company] = $this->context('reports.view');
        $accounts = BankAccount::query()->with('transactions')->where('company_id', $company->id)->get();
        $ledgerAccounts = Account::query()->where('company_id', $company->id)->where('is_postable', true)->orderBy('code')->get();
        $postedBankLines = JournalEntryLine::query()->with(['entry', 'account'])->where('company_id', $company->id)->whereHas('entry', fn ($query) => $query->where('status', 'posted'))->whereIn('account_id', $accounts->pluck('account_id'))->latest('id')->limit(200)->get();

        return view('livewire.banking.index', compact('company', 'accounts', 'ledgerAccounts', 'postedBankLines'));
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
