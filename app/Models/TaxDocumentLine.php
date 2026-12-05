<?php

namespace App\Models;

use Database\Factories\TaxDocumentLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxDocumentLine extends Model
{
    /** @use HasFactory<TaxDocumentLineFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'tax_document_id', 'line_number', 'description', 'quantity', 'unit_price', 'tax_category', 'line_total'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'unit_price' => 'decimal:4', 'line_total' => 'decimal:4'];
    }
}
