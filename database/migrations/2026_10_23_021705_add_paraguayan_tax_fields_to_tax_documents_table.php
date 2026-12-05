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
        Schema::table('tax_documents', function (Blueprint $table) {
            $table->char('marangatu_document_code', 3)->nullable()->after('document_type');
            $table->char('identification_type_code', 2)->default('11')->after('third_party_id');
            $table->char('operation_condition', 1)->default('1')->after('currency_code');
            $table->decimal('exchange_rate', 19, 6)->default(1)->after('operation_condition');
            $table->boolean('imputes_vat')->default(true)->after('exchange_rate');
            $table->boolean('imputes_ire')->default(true)->after('imputes_vat');
            $table->boolean('imputes_irp_rsp')->default(false)->after('imputes_ire');
            $table->boolean('not_imputed')->default(false)->after('imputes_irp_rsp');
            $table->boolean('vat_credit_eligible')->default(true)->after('not_imputed');
            $table->decimal('ire_deductible_percentage', 5, 2)->default(100)->after('vat_credit_eligible');
            $table->string('associated_document_number', 20)->nullable()->after('ire_deductible_percentage');
            $table->string('associated_timbrado', 8)->nullable()->after('associated_document_number');
            $table->string('source_type', 20)->default('manual')->after('associated_timbrado');
            $table->text('review_notes')->nullable()->after('source_type');
            $table->timestampTz('cancelled_at')->nullable()->after('review_notes');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->restrictOnDelete();
            $table->index(['company_id', 'issued_on', 'status'], 'tax_documents_period_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tax_documents', function (Blueprint $table) {
            $table->dropIndex('tax_documents_period_status_index');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn([
                'marangatu_document_code',
                'identification_type_code',
                'operation_condition',
                'exchange_rate',
                'imputes_vat',
                'imputes_ire',
                'imputes_irp_rsp',
                'not_imputed',
                'vat_credit_eligible',
                'ire_deductible_percentage',
                'associated_document_number',
                'associated_timbrado',
                'source_type',
                'review_notes',
                'cancelled_at',
            ]);
        });
    }
};
