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
        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_firm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 100);
            $table->nullableMorphs('subject');
            $table->string('origin', 30);
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestampTz('occurred_at');
            $table->index(['accounting_firm_id', 'occurred_at']);
            $table->foreign(['accounting_firm_id', 'company_id'])
                ->references(['accounting_firm_id', 'id'])->on('companies')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
