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
        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->unsignedSmallInteger('year');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->unique(['company_id', 'year']);
            $table->unique(['accounting_firm_id', 'company_id', 'id']);
            $table->foreign(['accounting_firm_id', 'company_id'])->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('fiscal_year_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('number');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->timestampTz('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['fiscal_year_id', 'number']);
            $table->unique(['accounting_firm_id', 'company_id', 'id']);
            $table->foreign(['accounting_firm_id', 'company_id'])->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
        Schema::create('account_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('normal_balance', 10);
            $table->string('statement', 20);
            $table->timestamps();
        });
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('account_type_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 40);
            $table->string('name');
            $table->boolean('is_postable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'code']);
            $table->unique(['accounting_firm_id', 'company_id', 'id']);
            $table->foreign(['accounting_firm_id', 'company_id'])->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
            $table->foreign('parent_id')->references('id')->on('accounts')->restrictOnDelete();
        });
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->string('code', 20);
            $table->string('name');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'code']);
            $table->unique(['accounting_firm_id', 'company_id', 'id']);
            $table->foreign(['accounting_firm_id', 'company_id'])->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('journal_id')->constrained()->restrictOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('number')->nullable();
            $table->date('entry_date');
            $table->string('description');
            $table->string('status', 20)->default('draft');
            $table->char('currency_code', 3)->default('PYG');
            $table->timestampTz('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->timestamps();
            $table->unique(['journal_id', 'number']);
            $table->unique(['accounting_firm_id', 'company_id', 'id']);
            $table->foreign('reversal_of_id')->references('id')->on('journal_entries')->restrictOnDelete();
            $table->foreign(['accounting_firm_id', 'company_id'])->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('journal_entry_id')->constrained()->restrictOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->string('description')->nullable();
            $table->decimal('debit', 19, 4)->default(0);
            $table->decimal('credit', 19, 4)->default(0);
            $table->timestamps();
            $table->unique(['journal_entry_id', 'line_number']);
            $table->index(['company_id', 'account_id']);
            $table->foreign(['accounting_firm_id', 'company_id'])->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('account_types');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('fiscal_years');
    }
};
