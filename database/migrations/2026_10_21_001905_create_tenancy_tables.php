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
        Schema::create('accounting_firms', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('legal_name');
            $table->string('trade_name')->nullable();
            $table->string('ruc', 20)->nullable();
            $table->string('dv', 2)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('timezone', 64)->default('America/Asuncion');
            $table->char('currency_code', 3)->default('PYG');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['ruc', 'dv']);
        });

        Schema::create('firm_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['accounting_firm_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firm_memberships');
        Schema::dropIfExists('accounting_firms');
    }
};
