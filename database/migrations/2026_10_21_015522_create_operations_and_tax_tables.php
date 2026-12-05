<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('third_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->string('type', 20)->default('customer');
            $table->string('name');
            $table->string('ruc', 20)->nullable();
            $table->string('dv', 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'ruc', 'dv']);
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'third_parties_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'third_parties_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('tax_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('third_party_id')->constrained()->restrictOnDelete();
            $table->string('book_type', 10);
            $table->string('document_type', 30)->default('invoice');
            $table->string('timbrado', 20)->nullable();
            $table->string('document_number', 30);
            $table->date('issued_on');
            $table->string('currency_code', 3)->default('PYG');
            $table->decimal('exempt_amount', 19, 4)->default(0);
            $table->decimal('taxable_5_amount', 19, 4)->default(0);
            $table->decimal('vat_5_amount', 19, 4)->default(0);
            $table->decimal('taxable_10_amount', 19, 4)->default(0);
            $table->decimal('vat_10_amount', 19, 4)->default(0);
            $table->decimal('total_amount', 19, 4);
            $table->string('status', 20)->default('confirmed');
            $table->foreignId('journal_entry_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'book_type', 'third_party_id', 'timbrado', 'document_number'], 'tax_documents_identity_unique');
            $table->index(['company_id', 'book_type', 'issued_on']);
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'tax_documents_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'tax_documents_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('tax_document_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('tax_document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('line_number');
            $table->string('description');
            $table->decimal('quantity', 19, 4)->default(1);
            $table->decimal('unit_price', 19, 4);
            $table->string('tax_category', 10);
            $table->decimal('line_total', 19, 4);
            $table->timestamps();
            $table->unique(['tax_document_id', 'line_number']);
            $table->foreign(['accounting_firm_id', 'company_id'], 'tax_document_lines_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('inventory_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->date('snapshot_date');
            $table->string('description');
            $table->string('status', 20)->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'snapshot_date']);
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'inventory_snapshots_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'inventory_snapshots_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('inventory_snapshot_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('inventory_snapshot_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('description');
            $table->decimal('quantity', 19, 4)->default(1);
            $table->decimal('unit_value', 19, 4);
            $table->decimal('total_value', 19, 4);
            $table->string('valuation_method', 30)->default('documented_cost');
            $table->timestamps();
            $table->foreign(['accounting_firm_id', 'company_id'], 'inventory_lines_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->string('bank_name');
            $table->string('account_number_masked', 40);
            $table->string('currency_code', 3)->default('PYG');
            $table->decimal('opening_balance', 19, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'bank_name', 'account_number_masked'], 'bank_accounts_identity_unique');
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'bank_accounts_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'bank_accounts_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->date('transaction_date');
            $table->string('reference')->nullable();
            $table->string('description');
            $table->decimal('amount', 19, 4);
            $table->string('status', 20)->default('pending');
            $table->string('source', 20)->default('manual');
            $table->string('source_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['bank_account_id', 'source_hash']);
            $table->index(['company_id', 'transaction_date', 'status']);
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'bank_transactions_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'bank_transactions_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->date('statement_date');
            $table->decimal('statement_balance', 19, 4);
            $table->string('status', 20)->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['bank_account_id', 'statement_date']);
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'reconciliations_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'reconciliations_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('reconciliation_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reconciliation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_transaction_id')->constrained()->restrictOnDelete();
            $table->foreignId('journal_entry_line_id')->constrained()->restrictOnDelete();
            $table->decimal('matched_amount', 19, 4);
            $table->timestamps();
            $table->unique(['reconciliation_id', 'bank_transaction_id', 'journal_entry_line_id'], 'reconciliation_match_unique');
        });

        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->string('type', 30);
            $table->string('original_name');
            $table->char('file_hash', 64);
            $table->string('status', 20)->default('preview');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('accepted_rows')->default(0);
            $table->unsignedInteger('rejected_rows')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'type', 'file_hash']);
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'import_batches_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'import_batches_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('payload');
            $table->string('status', 20);
            $table->text('error_message')->nullable();
            $table->string('result_type')->nullable();
            $table->unsignedBigInteger('result_id')->nullable();
            $table->timestamps();
            $table->unique(['import_batch_id', 'row_number']);
        });

        Schema::create('tax_form_versions', function (Blueprint $table) {
            $table->id();
            $table->string('form_code', 10);
            $table->string('version', 10);
            $table->string('name');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->text('legal_source');
            $table->json('field_definitions')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->unique(['form_code', 'version']);
        });

        Schema::create('tax_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('tax_form_version_id')->constrained()->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 30)->default('draft_unverified');
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('generated_at');
            $table->json('calculation_trace')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'tax_form_version_id', 'period_start', 'period_end'], 'tax_return_period_unique');
            $table->unique(['accounting_firm_id', 'company_id', 'id'], 'tax_returns_tenant_unique');
            $table->foreign(['accounting_firm_id', 'company_id'], 'tax_returns_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });

        Schema::create('tax_return_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_return_id')->constrained()->cascadeOnDelete();
            $table->string('field_code', 50);
            $table->string('label');
            $table->decimal('amount', 19, 4)->default(0);
            $table->string('source_type', 30)->default('calculated');
            $table->json('trace')->nullable();
            $table->timestamps();
            $table->unique(['tax_return_id', 'field_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_return_values');
        Schema::dropIfExists('tax_returns');
        Schema::dropIfExists('tax_form_versions');
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('reconciliation_matches');
        Schema::dropIfExists('reconciliations');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('inventory_snapshot_lines');
        Schema::dropIfExists('inventory_snapshots');
        Schema::dropIfExists('tax_document_lines');
        Schema::dropIfExists('tax_documents');
        Schema::dropIfExists('third_parties');
    }
};
