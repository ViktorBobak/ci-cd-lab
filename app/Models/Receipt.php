<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'number',
        'fiscal_number',
        'issued_at',
        'total',
        'vat_total',
        'print_status',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'total' => 'float',
            'vat_total' => 'float',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
