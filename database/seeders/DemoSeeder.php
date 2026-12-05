<?php

namespace Database\Seeders;

use App\Domain\Accounting\Actions\CreateJournalEntry;
use App\Domain\Accounting\Actions\InitializeCompanyAccounting;
use App\Domain\Accounting\Actions\PostJournalEntry;
use App\Domain\Companies\Actions\CreateCompany;
use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\Account;
use App\Models\AccountingFirm;
use App\Models\AccountingPeriod;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\CompanyAccountingSetting;
use App\Models\CompanyMembership;
use App\Models\FirmMembership;
use App\Models\InventorySnapshot;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\Reconciliation;
use App\Models\ReconciliationMatch;
use App\Models\Role;
use App\Models\TaxDocument;
use App\Models\TaxFormVersion;
use App\Models\TaxReturn;
use App\Models\ThirdParty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AuthorizationSeeder::class);

        DB::transaction(function (): void {
            $user = User::query()->updateOrCreate(
                ['email' => 'demo@contable.test'],
                ['name' => 'Usuario Demo', 'password' => 'Demo12345!', 'email_verified_at' => now()],
            );

            $firm = AccountingFirm::query()->where('ruc', '80000001')->where('dv', '1')->first()
                ?? app(CreateAccountingFirm::class)->handle($user, [
                    'legal_name' => 'Estudio Contable Demo',
                    'trade_name' => 'Demo PY',
                    'ruc' => '80000001',
                    'dv' => '1',
                ]);

            $membership = FirmMembership::query()->firstOrCreate(
                ['accounting_firm_id' => $firm->id, 'user_id' => $user->id],
                ['status' => 'active', 'joined_at' => now()],
            );
            $membership->roles()->syncWithoutDetaching(Role::query()->where('code', 'owner')->sole());

            $company = Company::query()
                ->where('accounting_firm_id', $firm->id)
                ->where('ruc', '80000002')
                ->where('dv', '2')
                ->first()
                ?? app(CreateCompany::class)->handle($user, $firm->id, [
                    'legal_name' => 'Comercial Demo S.A.',
                    'trade_name' => 'Comercial Demo',
                    'ruc' => '80000002',
                    'dv' => '2',
                    'taxpayer_type' => 'IRE General',
                ]);

            CompanyMembership::query()->firstOrCreate([
                'accounting_firm_id' => $firm->id,
                'company_id' => $company->id,
                'user_id' => $user->id,
            ]);

            $year = now()->year;
            app(InitializeCompanyAccounting::class)->handle($user, $company, $year);

            $accounts = Account::query()
                ->where('company_id', $company->id)
                ->whereIn('code', ['1.1.02', '1.1.03', '1.1.04', '2.1.01', '2.1.02', '4.1.01', '5.1.01'])
                ->get()
                ->keyBy('code');

            CompanyAccountingSetting::query()->updateOrCreate(
                ['company_id' => $company->id],
                [
                    'accounting_firm_id' => $firm->id,
                    'purchase_expense_account_id' => $accounts['5.1.01']->id,
                    'purchase_vat_account_id' => $accounts['1.1.04']->id,
                    'purchase_payable_account_id' => $accounts['2.1.01']->id,
                    'sale_receivable_account_id' => $accounts['1.1.03']->id,
                    'sale_revenue_account_id' => $accounts['4.1.01']->id,
                    'sale_vat_account_id' => $accounts['2.1.02']->id,
                ],
            );

            $entryDate = Carbon::create($year, 4, 15)->toDateString();
            $saleEntry = $this->seedEntry($user, $company, $entryDate, 'Venta demo contado', [
                ['account_id' => $accounts['1.1.03']->id, 'description' => 'Crédito al cliente', 'debit' => '2200000.0000', 'credit' => '0.0000'],
                ['account_id' => $accounts['4.1.01']->id, 'description' => 'Venta gravada', 'debit' => '0.0000', 'credit' => '2000000.0000'],
                ['account_id' => $accounts['2.1.02']->id, 'description' => 'IVA débito fiscal', 'debit' => '0.0000', 'credit' => '200000.0000'],
            ]);
            $purchaseEntry = $this->seedEntry($user, $company, $entryDate, 'Compra demo mercaderías', [
                ['account_id' => $accounts['5.1.01']->id, 'description' => 'Compra gravada', 'debit' => '1000000.0000', 'credit' => '0.0000'],
                ['account_id' => $accounts['1.1.04']->id, 'description' => 'IVA crédito fiscal', 'debit' => '100000.0000', 'credit' => '0.0000'],
                ['account_id' => $accounts['2.1.01']->id, 'description' => 'Deuda con proveedor', 'debit' => '0.0000', 'credit' => '1100000.0000'],
            ]);
            $collectionEntry = $this->seedEntry($user, $company, $entryDate, 'Cobro bancario demo', [
                ['account_id' => $accounts['1.1.02']->id, 'description' => 'Depósito bancario', 'debit' => '2200000.0000', 'credit' => '0.0000'],
                ['account_id' => $accounts['1.1.03']->id, 'description' => 'Cancelación del cliente', 'debit' => '0.0000', 'credit' => '2200000.0000'],
            ]);

            $customer = $this->seedThirdParty($firm->id, $company->id, 'customer', 'Cliente Demo S.R.L.', '80000003', '3');
            $supplier = $this->seedThirdParty($firm->id, $company->id, 'supplier', 'Proveedor Demo S.A.', '80000004', '4');

            $this->seedTaxDocument($user, $company, $customer, $saleEntry, 'sale', '001-001-0000001', '2000000.0000', '200000.0000', '2200000.0000', $entryDate);
            $this->seedTaxDocument($user, $company, $supplier, $purchaseEntry, 'purchase', '001-001-0000002', '1000000.0000', '100000.0000', '1100000.0000', $entryDate);

            $snapshotDate = Carbon::create($year, 4, 30)->toDateString();
            $snapshot = InventorySnapshot::query()->where('company_id', $company->id)->whereDate('snapshot_date', $snapshotDate)->first()
                ?? new InventorySnapshot(['company_id' => $company->id, 'snapshot_date' => $snapshotDate]);
            $snapshot->fill(['accounting_firm_id' => $firm->id, 'description' => 'Inventario general demo', 'status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()])->save();
            $snapshot->lines()->updateOrCreate(
                ['description' => 'Mercaderías para la venta'],
                ['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'category' => 'Mercaderías', 'quantity' => '100.0000', 'unit_value' => '25000.0000', 'total_value' => '2500000.0000', 'valuation_method' => 'documented_cost'],
            );

            $bankAccount = BankAccount::query()->updateOrCreate(
                ['company_id' => $company->id, 'bank_name' => 'Banco Demo', 'account_number_masked' => '**** 1234'],
                ['accounting_firm_id' => $firm->id, 'account_id' => $accounts['1.1.02']->id, 'currency_code' => 'PYG', 'opening_balance' => '0.0000', 'is_active' => true],
            );
            $transaction = BankTransaction::query()->updateOrCreate(
                ['bank_account_id' => $bankAccount->id, 'source_hash' => hash('sha256', 'demo-bank-deposit')],
                ['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'transaction_date' => $entryDate, 'reference' => 'DEP-DEMO-001', 'description' => 'Cobro de factura demo', 'amount' => '2200000.0000', 'status' => 'matched', 'source' => 'manual'],
            );
            $reconciliation = Reconciliation::query()->where('bank_account_id', $bankAccount->id)->whereDate('statement_date', $snapshotDate)->first()
                ?? new Reconciliation(['bank_account_id' => $bankAccount->id, 'statement_date' => $snapshotDate]);
            $reconciliation->fill(['accounting_firm_id' => $firm->id, 'company_id' => $company->id, 'statement_balance' => '2200000.0000', 'status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()])->save();
            ReconciliationMatch::query()->updateOrCreate(
                ['reconciliation_id' => $reconciliation->id, 'bank_transaction_id' => $transaction->id, 'journal_entry_line_id' => $collectionEntry->lines()->where('account_id', $accounts['1.1.02']->id)->value('id')],
                ['matched_amount' => '2200000.0000'],
            );

            $form = TaxFormVersion::query()->updateOrCreate(
                ['form_code' => '120', 'version' => 'demo'],
                ['name' => 'Formulario 120 - IVA Demo', 'effective_from' => "$year-01-01", 'legal_source' => 'Datos ficticios para pruebas; verificar normativa vigente.', 'field_definitions' => [], 'is_verified' => false],
            );
            $taxReturn = TaxReturn::query()
                ->where('company_id', $company->id)
                ->where('tax_form_version_id', $form->id)
                ->whereDate('period_start', "$year-04-01")
                ->whereDate('period_end', "$year-04-30")
                ->first() ?? new TaxReturn(['company_id' => $company->id, 'tax_form_version_id' => $form->id, 'period_start' => "$year-04-01", 'period_end' => "$year-04-30"]);
            $taxReturn->fill(['accounting_firm_id' => $firm->id, 'status' => 'draft_unverified', 'generated_by' => $user->id, 'generated_at' => now(), 'calculation_trace' => ['source' => 'DemoSeeder']])->save();
            $taxReturn->values()->updateOrCreate(
                ['field_code' => 'IVA_DEBITO'],
                ['label' => 'IVA débito fiscal', 'amount' => '200000.0000', 'source_type' => 'calculated', 'trace' => ['entry_id' => $saleEntry->id]],
            );
            $taxReturn->values()->updateOrCreate(
                ['field_code' => 'IVA_CREDITO'],
                ['label' => 'IVA crédito fiscal', 'amount' => '100000.0000', 'source_type' => 'calculated', 'trace' => ['entry_id' => $purchaseEntry->id]],
            );
        });
    }

    /** @param list<array{account_id:int, description:string, debit:string, credit:string}> $lines */
    private function seedEntry(User $user, Company $company, string $date, string $description, array $lines): JournalEntry
    {
        $existingEntry = JournalEntry::query()->where('company_id', $company->id)->where('description', $description)->first();

        if ($existingEntry !== null) {
            return $existingEntry;
        }

        $period = AccountingPeriod::query()->where('company_id', $company->id)->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->sole();
        $journal = Journal::query()->where('company_id', $company->id)->where('code', 'GEN')->sole();
        $entry = app(CreateJournalEntry::class)->handle($user, $company, $period, $journal, $date, $description, $lines);

        return app(PostJournalEntry::class)->handle($user, $entry);
    }

    private function seedThirdParty(int $firmId, int $companyId, string $type, string $name, string $ruc, string $dv): ThirdParty
    {
        return ThirdParty::query()->updateOrCreate(
            ['company_id' => $companyId, 'ruc' => $ruc, 'dv' => $dv],
            ['accounting_firm_id' => $firmId, 'type' => $type, 'name' => $name, 'is_active' => true],
        );
    }

    private function seedTaxDocument(User $user, Company $company, ThirdParty $thirdParty, JournalEntry $entry, string $bookType, string $number, string $taxableAmount, string $vatAmount, string $totalAmount, string $date): void
    {
        $document = TaxDocument::query()->updateOrCreate(
            ['company_id' => $company->id, 'book_type' => $bookType, 'third_party_id' => $thirdParty->id, 'timbrado' => '12345678', 'document_number' => $number],
            ['accounting_firm_id' => $company->accounting_firm_id, 'identification_type_code' => '11', 'document_type' => 'invoice', 'marangatu_document_code' => '109', 'issued_on' => $date, 'currency_code' => 'PYG', 'operation_condition' => '1', 'imputes_vat' => true, 'imputes_ire' => true, 'imputes_irp_rsp' => false, 'not_imputed' => false, 'vat_credit_eligible' => true, 'ire_deductible_percentage' => '100.00', 'source_type' => 'demo', 'exempt_amount' => '0.0000', 'taxable_5_amount' => '0.0000', 'vat_5_amount' => '0.0000', 'taxable_10_amount' => $taxableAmount, 'vat_10_amount' => $vatAmount, 'total_amount' => $totalAmount, 'status' => 'confirmed', 'journal_entry_id' => $entry->id, 'created_by' => $user->id],
        );
        $document->lines()->updateOrCreate(
            ['line_number' => 1],
            ['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'description' => $bookType === 'sale' ? 'Venta de mercaderías' : 'Compra de mercaderías', 'quantity' => '1.0000', 'unit_price' => $totalAmount, 'tax_category' => 'vat_10', 'line_total' => $totalAmount],
        );
    }
}
