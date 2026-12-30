<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentMail extends Model
{
    public const TYPE_LABELS = [
        'order_confirmation' => 'Order confirmation',
        'order_shipped' => 'Order shipped',
        'stock_warning' => 'Stock warning',
    ];

    protected $fillable = ['type', 'to_email', 'to_name', 'subject', 'body', 'order_id', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }
}
