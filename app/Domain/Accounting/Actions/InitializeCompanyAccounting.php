<?php

namespace App\Domain\Accounting\Actions;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AccountType;
use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InitializeCompanyAccounting
{
    public function handle(User $actor, Company $company, int $year): FiscalYear
    {
        return DB::transaction(function () use ($actor, $company, $year): FiscalYear {
            $fiscalYear = FiscalYear::query()->firstOrCreate(['company_id' => $company->id, 'year' => $year], ['accounting_firm_id' => $company->accounting_firm_id, 'starts_on' => "$year-01-01", 'ends_on' => "$year-12-31", 'status' => 'open']);
            foreach (range(1, 12) as $month) {
                $start = Carbon::create($year, $month, 1)->startOfMonth();
                AccountingPeriod::query()->firstOrCreate(['fiscal_year_id' => $fiscalYear->id, 'number' => $month], ['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'starts_on' => $start->toDateString(), 'ends_on' => $start->copy()->endOfMonth()->toDateString(), 'status' => 'open']);
            }
            Journal::query()->firstOrCreate(['company_id' => $company->id, 'code' => 'GEN'], ['accounting_firm_id' => $company->accounting_firm_id, 'name' => 'Diario General']);
            $types = collect([
                'asset' => ['Activo', 'debit', 'balance'], 'liability' => ['Pasivo', 'credit', 'balance'], 'equity' => ['Patrimonio', 'credit', 'balance'],
                'revenue' => ['Ingreso', 'credit', 'income'], 'expense' => ['Gasto', 'debit', 'income'],
            ])->map(fn (array $data, string $code): AccountType => AccountType::query()->firstOrCreate(['code' => $code], ['name' => $data[0], 'normal_balance' => $data[1], 'statement' => $data[2]]));
            $accounts = [['1.1.01', 'Caja', 'asset'], ['1.1.02', 'Bancos', 'asset'], ['1.1.03', 'Créditos por cobrar', 'asset'], ['1.1.04', 'IVA crédito fiscal', 'asset'], ['1.2.01', 'Inventarios', 'asset'], ['2.1.01', 'Proveedores', 'liability'], ['2.1.02', 'IVA débito fiscal', 'liability'], ['3.1.01', 'Capital', 'equity'], ['4.1.01', 'Ingresos por ventas', 'revenue'], ['5.1.01', 'Gastos generales', 'expense'], ['5.1.02', 'Costo de ventas', 'expense']];
            foreach ($accounts as [$code, $name, $type]) {
                Account::query()->firstOrCreate(['company_id' => $company->id, 'code' => $code], ['accounting_firm_id' => $company->accounting_firm_id, 'account_type_id' => $types[$type]->id, 'name' => $name, 'is_postable' => true]);
            }
            AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $actor->id, 'event_type' => 'accounting.initialized', 'subject_type' => Company::class, 'subject_id' => $company->id, 'origin' => 'application', 'metadata' => ['year' => $year], 'occurred_at' => now()]);

            return $fiscalYear;
        });
    }
}
