<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class DiscountCode extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'min_order_cents', 'max_uses', 'expires_at', 'is_active', 'used_count',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_order_cents' => 'integer',
            'max_uses' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'used_count' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('expires_at', '>=', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isAvailable(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    public function discountFor(int $subtotalCents): int
    {
        if ($this->type === 'percent') {
            $discount = intdiv($subtotalCents * $this->value + 50, 100);
        } else {
            $discount = $this->value;
        }

        return min($discount, $subtotalCents);
    }

    public function description(): string
    {
        $amount = $this->type === 'percent'
            ? $this->value.'% off'
            : money($this->value).' off';

        if ($this->min_order_cents > 0) {
            $amount .= ' orders over '.money($this->min_order_cents);
        }

        return $amount;
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Paused';
        }

        return $this->isExpired() ? 'Expired' : 'Active';
    }
}
