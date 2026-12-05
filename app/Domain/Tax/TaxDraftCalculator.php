<?php

namespace App\Domain\Tax;

use App\Models\Company;
use App\Models\JournalEntryLine;
use App\Models\TaxAdjustment;
use App\Models\TaxDocument;
use Illuminate\Validation\ValidationException;

class TaxDraftCalculator
{
    /** @return array<string, array{string, string}> */
    public function calculate(string $formCode, Company $company, string $from, string $to): array
    {
        return match ($formCode) {
            '120' => $this->form120($company, $from, $to),
            '500' => $this->form500($company, $from, $to),
            '501' => $this->form501($company, $from, $to),
            default => throw ValidationException::withMessages(['formCode' => 'Formulario tributario no admitido.']),
        };
    }

    /** @return array<string, array{string, string}> */
    private function form120(Company $company, string $from, string $to): array
    {
        $documents = TaxDocument::query()->where('company_id', $company->id)->where('status', 'confirmed')->whereBetween('issued_on', [$from, $to]);
        $sales = (clone $documents)->where('book_type', 'sale');
        $purchases = (clone $documents)->where('book_type', 'purchase')->where('imputes_vat', true)->where('vat_credit_eligible', true);
        $debit = bcadd((string) $sales->sum('vat_5_amount'), (string) $sales->sum('vat_10_amount'), 4);
        $credit = bcadd((string) $purchases->sum('vat_5_amount'), (string) $purchases->sum('vat_10_amount'), 4);
        [$additions, $deductions] = $this->adjustments($company, '120', $from, $to);
        $balance = bcsub(bcadd($debit, $additions, 4), bcadd($credit, $deductions, 4), 4);
        $salesBase5 = (string) $sales->sum('taxable_5_amount');
        $salesVat5 = (string) $sales->sum('vat_5_amount');
        $salesBase10 = (string) $sales->sum('taxable_10_amount');
        $salesVat10 = (string) $sales->sum('vat_10_amount');
        $salesExempt = (string) $sales->sum('exempt_amount');
        $taxableTotal = bcadd(bcadd($salesBase5, $salesBase10, 4), $salesExempt, 4);
        $taxpayerBalance = bccomp($balance, '0.0000', 4) < 0 ? bcmul($balance, '-1', 4) : '0.0000';
        $treasuryBalance = bccomp($balance, '0.0000', 4) > 0 ? $balance : '0.0000';

        return [
            'box_10' => ['Casilla 10 · Ventas gravadas al 10% (base)', $salesBase10],
            'box_22' => ['Casilla 22 · IVA débito al 10%', $salesVat10],
            'box_151' => ['Casilla 151 · Otras ventas gravadas al 5% (base)', $salesBase5],
            'box_157' => ['Casilla 157 · IVA débito al 5%', $salesVat5],
            'box_12' => ['Casilla 12 · Ventas exoneradas/no alcanzadas', $salesExempt],
            'box_18' => ['Casilla 18 · Total monto imponible', $taxableTotal],
            'box_21' => ['Casilla 21 · Total IVA débito 5%', $salesVat5],
            'box_24' => ['Casilla 24 · Total IVA débito 10%', $salesVat10],
            'box_43' => ['Casilla 43 · IVA crédito mercado interno', $credit],
            'box_44' => ['Casilla 44 · IVA débito', $debit],
            'box_45' => ['Casilla 45 · IVA crédito', $credit],
            'box_47' => ['Casilla 47 · Saldo técnico a favor del contribuyente', $taxpayerBalance],
            'box_48' => ['Casilla 48 · Saldo técnico a favor del fisco', $treasuryBalance],
            'box_50' => ['Casilla 50 · Impuesto determinado estimado', $treasuryBalance],
            'eligible_purchase_vat' => ['IVA crédito fiscal elegible', $credit],
            'manual_additions' => ['Ajustes que incrementan el saldo', $additions],
            'manual_deductions' => ['Ajustes que disminuyen el saldo', $deductions],
            'estimated_balance' => ['Saldo técnico estimado', $balance],
        ];
    }

    /** @return array<string, array{string, string}> */
    private function form500(Company $company, string $from, string $to): array
    {
        [$revenue, $expenses] = $this->accountingResult($company, $from, $to);
        [$additions, $deductions] = $this->adjustments($company, '500', $from, $to);
        $accountingResult = bcsub($revenue, $expenses, 4);
        $calculatedIncome = bcsub(bcadd($accountingResult, $additions, 4), $deductions, 4);
        $taxableIncome = bccomp($calculatedIncome, '0.0000', 4) > 0 ? $calculatedIncome : '0.0000';
        $estimatedTax = bcmul($taxableIncome, '0.10', 4);

        return [
            'box_77' => ['Casilla 77 · Total de ingresos brutos estimados', $revenue],
            'box_78' => ['Casilla 78 · Total de ingresos netos estimados', $revenue],
            'box_79' => ['Casilla 79 · Total de ingresos netos gravados estimados', $revenue],
            'box_83' => ['Casilla 83 · Total de costos y gastos contables', $expenses],
            'box_84' => ['Casilla 84 · Total deducible luego de conciliación', bcsub(bcadd($expenses, $deductions, 4), $additions, 4)],
            'box_103' => ['Casilla 103 · Renta neta del ejercicio estimada', $taxableIncome],
            'box_106' => ['Casilla 106 · Renta neta imponible estimada', $taxableIncome],
            'box_116' => ['Casilla 116 · Impuesto sobre renta estimado', $estimatedTax],
            'box_120' => ['Casilla 120 · Total impuesto determinado estimado', $estimatedTax],
            'accounting_revenue' => ['Ingresos contables', $revenue],
            'accounting_expenses' => ['Costos y gastos contables', $expenses],
            'accounting_result' => ['Resultado contable', $accountingResult],
            'tax_additions' => ['Adiciones fiscales documentadas', $additions],
            'tax_deductions' => ['Deducciones fiscales documentadas', $deductions],
            'taxable_income' => ['Renta neta imponible estimada', $taxableIncome],
        ];
    }

    /** @return array<string, array{string, string}> */
    private function form501(Company $company, string $from, string $to): array
    {
        [$revenue, $expenses] = $this->accountingResult($company, $from, $to);
        [$additions, $deductions] = $this->adjustments($company, '501', $from, $to);
        $calculatedRealIncome = bcsub(bcadd(bcsub($revenue, $expenses, 4), $additions, 4), $deductions, 4);
        $realIncome = bccomp($calculatedRealIncome, '0.0000', 4) > 0 ? $calculatedRealIncome : '0.0000';
        $presumedIncome = bcmul($revenue, '0.30', 4);
        $taxableIncome = bccomp($realIncome, $presumedIncome, 4) <= 0 ? $realIncome : $presumedIncome;
        $determinedTax = bcmul($taxableIncome, '0.10', 4);

        return [
            'box_10' => ['Casilla 10 · Total de ingresos del ejercicio', $revenue],
            'box_11' => ['Casilla 11 · Total de egresos del ejercicio', $expenses],
            'box_12' => ['Casilla 12 · Renta neta real', $realIncome],
            'box_13' => ['Casilla 13 · Facturación bruta anual', $revenue],
            'box_14' => ['Casilla 14 · Renta neta presunta (30%)', $presumedIncome],
            'box_21' => ['Casilla 21 · Base imponible', $taxableIncome],
            'box_22' => ['Casilla 22 · Impuesto determinado', $determinedTax],
            'annual_income' => ['Ingresos del ejercicio sin IVA', $revenue],
            'annual_expenses' => ['Egresos relacionados con la actividad', $expenses],
            'real_net_income' => ['Renta neta real', $realIncome],
            'presumed_net_income' => ['Renta neta presunta (30%)', $presumedIncome],
            'taxable_income' => ['Base imponible estimada (menor renta)', $taxableIncome],
            'tax_additions' => ['Adiciones documentadas', $additions],
            'tax_deductions' => ['Deducciones documentadas', $deductions],
        ];
    }

    /** @return array{string, string} */
    private function accountingResult(Company $company, string $from, string $to): array
    {
        $rows = JournalEntryLine::query()->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')->join('account_types', 'account_types.id', '=', 'accounts.account_type_id')->where('journal_entries.company_id', $company->id)->where('journal_entries.status', 'posted')->whereBetween('journal_entries.entry_date', [$from, $to])->whereIn('account_types.code', ['revenue', 'expense'])->selectRaw('account_types.code, SUM(journal_entry_lines.credit - journal_entry_lines.debit) as amount')->groupBy('account_types.code')->pluck('amount', 'code');

        return [(string) ($rows['revenue'] ?? '0.0000'), bcmul((string) ($rows['expense'] ?? '0.0000'), '-1', 4)];
    }

    /** @return array{string, string} */
    private function adjustments(Company $company, string $formCode, string $from, string $to): array
    {
        $query = TaxAdjustment::query()->where('company_id', $company->id)->where('form_code', $formCode)->whereDate('period_start', $from)->whereDate('period_end', $to);

        return [(string) (clone $query)->where('operation', 'addition')->sum('amount'), (string) (clone $query)->where('operation', 'deduction')->sum('amount')];
    }
}
