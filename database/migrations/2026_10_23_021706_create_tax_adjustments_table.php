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
        Schema::create('tax_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->string('form_code', 10);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('field_code', 50);
            $table->string('label');
            $table->string('operation', 20);
            $table->decimal('amount', 19, 4);
            $table->text('reason');
            $table->string('legal_reference')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'form_code', 'period_start', 'period_end'], 'tax_adjustments_period_index');
            $table->foreign(['accounting_firm_id', 'company_id'], 'tax_adjustments_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_adjustments');
    }
};
