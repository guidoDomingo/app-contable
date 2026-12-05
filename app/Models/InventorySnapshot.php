<?php

namespace App\Models;

use Database\Factories\InventorySnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventorySnapshot extends Model
{
    /** @use HasFactory<InventorySnapshotFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'snapshot_date', 'description', 'status', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['snapshot_date' => 'date', 'approved_at' => 'datetime'];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InventorySnapshotLine::class);
    }
}
