<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'card_number',
        'discount_percent',
        'bonus_balance',
        'issued_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'float',
            'bonus_balance' => 'float',
            'issued_at' => 'date',
        ];
    }

    /**
     * Зв'язок 1:1 — картка належить одному покупцю.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
