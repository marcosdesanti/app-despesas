<?php

namespace App\Models;

use BackedEnum;
use Database\Factories\NfceImportLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use UnitEnum;

class NfceImportLog extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'response_data' => 'array',
            'log_lines' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function newFactory(): NfceImportLogFactory
    {
        return NfceImportLogFactory::new();
    }
}
