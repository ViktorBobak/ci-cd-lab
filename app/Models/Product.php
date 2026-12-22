<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'sku',
        'barcode',
        'name',
        'price',
        'cost_price',
        'vat_rate',
        'stock_quantity',
        'min_stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'cost_price' => 'float',
            'vat_rate' => 'float',
            'stock_quantity' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Зв'язок M:1 — товар належить одній категорії.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Зв'язок M:M — товар постачають багато постачальників.
     */
    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class)
            ->withPivot(['supply_price', 'lead_time_days', 'is_primary'])
            ->withTimestamps();
    }

    /**
     * Зв'язок 1:M — товар входить у багато позицій продажів.
     */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByBarcode(Builder $query, string $barcode): Builder
    {
        return $query->where('barcode', $barcode);
    }

    /**
     * Операція Product::isAvailable з діаграми класів ЛР №2.
     */
    public function isAvailable(int $quantity = 1): bool
    {
        return $this->is_active && $this->stock_quantity >= $quantity;
    }

    /**
     * Операція Product::calculateVat — сума ПДВ для партії товару.
     */
    public function calculateVat(int $quantity = 1): float
    {
        return round($this->price * $quantity * $this->vat_rate / 100, 2);
    }

    /**
     * Операція Product::getFinalPrice — ціна зі знижкою у відсотках.
     */
    public function getFinalPrice(float $discountPercent = 0.0): float
    {
        return round($this->price * (1 - $discountPercent / 100), 2);
    }
}
