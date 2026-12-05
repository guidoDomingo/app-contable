<?php

namespace App\Models;

use Database\Factories\ReconciliationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reconciliation extends Model
{
    /** @use HasFactory<ReconciliationFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'bank_account_id', 'statement_date', 'statement_balance', 'status', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['statement_date' => 'date', 'statement_balance' => 'decimal:4', 'approved_at' => 'datetime'];
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ReconciliationMatch::class);
    }
}
