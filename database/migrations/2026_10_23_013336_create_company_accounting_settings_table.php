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
        Schema::create('company_accounting_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('purchase_expense_account_id')->nullable();
            $table->foreignId('purchase_vat_account_id')->nullable();
            $table->foreignId('purchase_payable_account_id')->nullable();
            $table->foreignId('sale_receivable_account_id')->nullable();
            $table->foreignId('sale_revenue_account_id')->nullable();
            $table->foreignId('sale_vat_account_id')->nullable();
            $table->timestamps();
            $table->unique('company_id');
            $table->foreign('purchase_expense_account_id', 'settings_purchase_expense_fk')->references('id')->on('accounts')->restrictOnDelete();
            $table->foreign('purchase_vat_account_id', 'settings_purchase_vat_fk')->references('id')->on('accounts')->restrictOnDelete();
            $table->foreign('purchase_payable_account_id', 'settings_purchase_payable_fk')->references('id')->on('accounts')->restrictOnDelete();
            $table->foreign('sale_receivable_account_id', 'settings_sale_receivable_fk')->references('id')->on('accounts')->restrictOnDelete();
            $table->foreign('sale_revenue_account_id', 'settings_sale_revenue_fk')->references('id')->on('accounts')->restrictOnDelete();
            $table->foreign('sale_vat_account_id', 'settings_sale_vat_fk')->references('id')->on('accounts')->restrictOnDelete();
            $table->foreign(['accounting_firm_id', 'company_id'], 'company_accounting_settings_company_fk')->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_accounting_settings');
    }
};
