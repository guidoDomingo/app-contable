<?php

namespace App\Models;

use Database\Factories\TaxDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $issued_on
 * @property string $exempt_amount
 * @property string $taxable_5_amount
 * @property string $vat_5_amount
 * @property string $taxable_10_amount
 * @property string $vat_10_amount
 * @property ThirdParty $thirdParty
 */
class TaxDocument extends Model
{
    /** @use HasFactory<TaxDocumentFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'third_party_id', 'identification_type_code', 'book_type', 'document_type', 'marangatu_document_code', 'timbrado', 'document_number', 'issued_on', 'currency_code', 'operation_condition', 'exchange_rate', 'imputes_vat', 'imputes_ire', 'imputes_irp_rsp', 'not_imputed', 'vat_credit_eligible', 'ire_deductible_percentage', 'associated_document_number', 'associated_timbrado', 'source_type', 'review_notes', 'exempt_amount', 'taxable_5_amount', 'vat_5_amount', 'taxable_10_amount', 'vat_10_amount', 'total_amount', 'status', 'journal_entry_id', 'created_by', 'cancelled_at', 'cancelled_by'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'exchange_rate' => 'decimal:6', 'imputes_vat' => 'boolean', 'imputes_ire' => 'boolean', 'imputes_irp_rsp' => 'boolean', 'not_imputed' => 'boolean', 'vat_credit_eligible' => 'boolean', 'ire_deductible_percentage' => 'decimal:2', 'exempt_amount' => 'decimal:4', 'taxable_5_amount' => 'decimal:4', 'vat_5_amount' => 'decimal:4', 'taxable_10_amount' => 'decimal:4', 'vat_10_amount' => 'decimal:4', 'total_amount' => 'decimal:4', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<ThirdParty, $this> */
    public function thirdParty(): BelongsTo
    {
        return $this->belongsTo(ThirdParty::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TaxDocumentLine::class);
    }
}
