<?php

namespace App\Models;

use Database\Factories\ReconciliationMatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReconciliationMatch extends Model
{
    /** @use HasFactory<ReconciliationMatchFactory> */
    use HasFactory;

    protected $fillable = ['reconciliation_id', 'bank_transaction_id', 'journal_entry_line_id', 'matched_amount'];

    protected function casts(): array
    {
        return ['matched_amount' => 'decimal:4'];
    }
}
