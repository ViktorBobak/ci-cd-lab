<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'bonus_balance',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'bonus_balance' => 'float',
            'registered_at' => 'datetime',
        ];
    }

    /**
     * Зв'язок 1:1 (композиція) — покупець володіє однією карткою лояльності.
     */
    public function loyaltyCard(): HasOne
    {
        return $this->hasOne(LoyaltyCard::class);
    }

    /**
     * Зв'язок 0..1:M — покупець може мати багато продажів.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
