<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'legal_name', 'trade_name', 'ruc', 'dv', 'taxpayer_type', 'status', 'timezone', 'base_currency', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(function (self $company): void {
            $company->public_id ??= (string) Str::uuid();
        });
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(AccountingFirm::class, 'accounting_firm_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_memberships')->withTimestamps();
    }
}
