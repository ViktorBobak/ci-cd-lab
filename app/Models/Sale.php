<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'customer_id',
        'receipt_number',
        'status',
        'subtotal',
        'discount_total',
        'vat_total',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'discount_total' => 'float',
            'vat_total' => 'float',
            'total' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Зв'язок 1:M (композиція) — продаж містить багато позицій.
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Зв'язок 1:M (композиція) — продаж оплачується одним або кількома платежами.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Зв'язок 1:1 (композиція) — продаж формує рівно один фіскальний чек.
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
