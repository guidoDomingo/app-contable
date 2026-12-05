<?php

namespace App\Models;

use Database\Factories\TaxReturnFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxReturn extends Model
{
    /** @use HasFactory<TaxReturnFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'tax_form_version_id', 'period_start', 'period_end', 'status', 'generated_by', 'generated_at', 'calculation_trace'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'generated_at' => 'datetime', 'calculation_trace' => 'array'];
    }

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(TaxFormVersion::class, 'tax_form_version_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(TaxReturnValue::class);
    }
}
