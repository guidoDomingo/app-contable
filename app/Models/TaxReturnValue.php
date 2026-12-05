<?php

namespace App\Models;

use Database\Factories\TaxReturnValueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxReturnValue extends Model
{
    /** @use HasFactory<TaxReturnValueFactory> */
    use HasFactory;

    protected $fillable = ['tax_return_id', 'field_code', 'label', 'amount', 'source_type', 'trace'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:4', 'trace' => 'array'];
    }
}
