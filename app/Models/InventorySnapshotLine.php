<?php

namespace App\Models;

use Database\Factories\InventorySnapshotLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventorySnapshotLine extends Model
{
    /** @use HasFactory<InventorySnapshotLineFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'inventory_snapshot_id', 'category', 'description', 'quantity', 'unit_value', 'total_value', 'valuation_method'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'unit_value' => 'decimal:4', 'total_value' => 'decimal:4'];
    }
}
