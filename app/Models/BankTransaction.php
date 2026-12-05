<?php

namespace App\Models;

use Database\Factories\BankTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTransaction extends Model
{
    /** @use HasFactory<BankTransactionFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'bank_account_id', 'transaction_date', 'reference', 'description', 'amount', 'status', 'source', 'source_hash'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'amount' => 'decimal:4'];
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }
}
