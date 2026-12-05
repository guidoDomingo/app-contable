<?php

namespace App\Models;

use Database\Factories\TaxFormVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxFormVersion extends Model
{
    /** @use HasFactory<TaxFormVersionFactory> */
    use HasFactory;

    protected $fillable = ['form_code', 'version', 'name', 'effective_from', 'effective_to', 'legal_source', 'field_definitions', 'is_verified'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date', 'field_definitions' => 'array', 'is_verified' => 'boolean'];
    }
}
