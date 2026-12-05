<?php

namespace App\Models;

use Database\Factories\AccountingFirmFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AccountingFirm extends Model
{
    /** @use HasFactory<AccountingFirmFactory> */
    use HasFactory;

    protected $fillable = ['legal_name', 'trade_name', 'ruc', 'dv', 'status', 'timezone', 'currency_code', 'created_by'];

    protected static function booted(): void
    {
        static::creating(function (self $firm): void {
            $firm->public_id ??= (string) Str::uuid();
        });
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(FirmMembership::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'firm_memberships')->withPivot(['id', 'status'])->withTimestamps();
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }
}
