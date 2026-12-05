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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('legal_name');
            $table->string('trade_name')->nullable();
            $table->string('ruc', 20);
            $table->string('dv', 2);
            $table->string('taxpayer_type', 40)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('timezone', 64)->default('America/Asuncion');
            $table->char('base_currency', 3)->default('PYG');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['accounting_firm_id', 'ruc', 'dv']);
            $table->unique(['accounting_firm_id', 'id']);
        });

        Schema::create('company_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'user_id']);
            $table->foreign(['accounting_firm_id', 'company_id'])
                ->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_memberships');
        Schema::dropIfExists('companies');
    }
};
