<?php

namespace App\Models;

use Database\Factories\ImportRowFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** @property array<string, string> $payload */
class ImportRow extends Model
{
    /** @use HasFactory<ImportRowFactory> */
    use HasFactory;

    protected $fillable = ['import_batch_id', 'row_number', 'payload', 'status', 'error_message', 'result_type', 'result_id'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
