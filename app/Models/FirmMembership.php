<?php

namespace App\Models;

use Database\Factories\FirmMembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FirmMembership extends Model
{
    /** @use HasFactory<FirmMembershipFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'user_id', 'status', 'invited_at', 'joined_at'];

    protected function casts(): array
    {
        return ['invited_at' => 'datetime', 'joined_at' => 'datetime'];
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(AccountingFirm::class, 'accounting_firm_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'firm_membership_roles');
    }
}
