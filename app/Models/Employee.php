<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'employee_code',
        'position',
        'hire_date',
        'hourly_rate',
        'shift_status',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'hourly_rate' => 'float',
        ];
    }

    /**
     * Зв'язок 1:1 — працівник має один обліковий запис користувача.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Зв'язок 1:M — працівник (касир) здійснює багато продажів.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
