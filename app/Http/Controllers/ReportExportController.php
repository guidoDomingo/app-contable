<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __invoke(Request $request, string $report): StreamedResponse
    {
        $request->merge(['report' => $report]);
        $data = $request->validate(['report' => ['required', Rule::in(['journal', 'ledger', 'purchases', 'sales', 'inventory', 'banking'])], 'from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        /** @var User $user */
        $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'reports.view'), 403);
        [$headers, $rows] = $this->report($company, $data['report'], $data['from'], $data['to']);

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safeCell(...), $row), ';');
            }
            fclose($output);
        }, $report.'-'.$company->ruc.'-'.$data['from'].'-'.$data['to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{list<string>, iterable<array<int, mixed>>} */
    private function report(Company $company, string $report, string $from, string $to): array
    {
        if (in_array($report, ['purchases', 'sales'], true)) {
            $rows = DB::table('tax_documents')->join('third_parties', 'third_parties.id', '=', 'tax_documents.third_party_id')->where('tax_documents.company_id', $company->id)->where('tax_documents.status', 'confirmed')->where('tax_documents.book_type', $report === 'purchases' ? 'purchase' : 'sale')->whereBetween('tax_documents.issued_on', [$from, $to])->orderBy('tax_documents.issued_on')->get(['tax_documents.issued_on', 'third_parties.ruc', 'third_parties.dv', 'third_parties.name', 'tax_documents.document_type', 'tax_documents.timbrado', 'tax_documents.document_number', 'tax_documents.exempt_amount', 'tax_documents.taxable_5_amount', 'tax_documents.vat_5_amount', 'tax_documents.taxable_10_amount', 'tax_documents.vat_10_amount', 'tax_documents.total_amount'])->map(fn ($row): array => (array) $row);

            return [['Fecha', 'RUC', 'DV', 'Tercero', 'Tipo', 'Timbrado', 'Número', 'Exenta', 'Base 5%', 'IVA 5%', 'Base 10%', 'IVA 10%', 'Total'], $rows];
        }
        if ($report === 'inventory') {
            $rows = DB::table('inventory_snapshot_lines')->join('inventory_snapshots', 'inventory_snapshots.id', '=', 'inventory_snapshot_lines.inventory_snapshot_id')->where('inventory_snapshots.company_id', $company->id)->where('inventory_snapshots.status', 'approved')->whereBetween('inventory_snapshots.snapshot_date', [$from, $to])->orderBy('inventory_snapshots.snapshot_date')->get(['inventory_snapshots.snapshot_date', 'inventory_snapshots.description as snapshot', 'inventory_snapshot_lines.category', 'inventory_snapshot_lines.description', 'inventory_snapshot_lines.quantity', 'inventory_snapshot_lines.unit_value', 'inventory_snapshot_lines.total_value', 'inventory_snapshot_lines.valuation_method'])->map(fn ($row): array => (array) $row);

            return [['Fecha', 'Corte', 'Categoría', 'Detalle', 'Cantidad', 'Valor unitario', 'Valor total', 'Método'], $rows];
        }
        if ($report === 'banking') {
            $rows = DB::table('bank_transactions')->join('bank_accounts', 'bank_accounts.id', '=', 'bank_transactions.bank_account_id')->where('bank_transactions.company_id', $company->id)->whereBetween('bank_transactions.transaction_date', [$from, $to])->orderBy('bank_transactions.transaction_date')->get(['bank_transactions.transaction_date', 'bank_accounts.bank_name', 'bank_accounts.account_number_masked', 'bank_transactions.reference', 'bank_transactions.description', 'bank_transactions.amount', 'bank_transactions.status'])->map(fn ($row): array => (array) $row);

            return [['Fecha', 'Banco', 'Cuenta', 'Referencia', 'Descripción', 'Importe', 'Estado'], $rows];
        }
        $base = DB::table('journal_entry_lines')->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')->where('journal_entries.company_id', $company->id)->where('journal_entries.status', 'posted')->whereBetween('journal_entries.entry_date', [$from, $to]);
        if ($report === 'journal') {
            $rows = $base->orderBy('journal_entries.entry_date')->orderBy('journal_entries.number')->orderBy('journal_entry_lines.line_number')->get(['journal_entries.entry_date', 'journal_entries.number', 'journal_entries.description', 'accounts.code', 'accounts.name', 'journal_entry_lines.debit', 'journal_entry_lines.credit'])->map(fn ($row): array => (array) $row);

            return [['Fecha', 'Asiento', 'Concepto', 'Código', 'Cuenta', 'Debe', 'Haber'], $rows];
        }
        $rows = $base->groupBy('accounts.id', 'accounts.code', 'accounts.name')->orderBy('accounts.code')->select(['accounts.code', 'accounts.name'])->selectRaw('SUM(journal_entry_lines.debit) as debe, SUM(journal_entry_lines.credit) as haber, SUM(journal_entry_lines.debit - journal_entry_lines.credit) as saldo')->get()->map(fn ($row): array => (array) $row);

        return [['Código', 'Cuenta', 'Debe', 'Haber', 'Saldo del período'], $rows];
    }

    private function safeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/u', $value) === 1 ? "'".$value : $value;
    }
}
