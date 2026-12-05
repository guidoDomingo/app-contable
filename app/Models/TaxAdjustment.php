<?php

namespace App\Models;

use Database\Factories\TaxAdjustmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxAdjustment extends Model
{
    /** @use HasFactory<TaxAdjustmentFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'form_code', 'period_start', 'period_end', 'field_code', 'label', 'operation', 'amount', 'reason', 'legal_reference', 'created_by'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'amount' => 'decimal:4'];
    }
}
