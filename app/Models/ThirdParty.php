<?php

namespace App\Models;

use Database\Factories\ThirdPartyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ThirdParty extends Model
{
    /** @use HasFactory<ThirdPartyFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'type', 'name', 'ruc', 'dv', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TaxDocument::class);
    }
}
