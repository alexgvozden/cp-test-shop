<?php

namespace App\Jobs;

use App\Models\ProductVariant;
use App\Models\SentMail;
use App\Support\MailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendStockWarning implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $threshold = (int) config('shop.low_stock_threshold', 5);

        $variants = ProductVariant::with('product')
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->orderBy('id')
            ->get();

        if ($variants->isEmpty()) {
            return;
        }

        $mail = MailTemplate::stockWarning($variants);

        SentMail::create([
            'type' => 'stock_warning',
            'to_email' => config('shop.staff_email'),
            'to_name' => config('shop.staff_name'),
            'subject' => $mail['subject'],
            'body' => $mail['body'],
            'order_id' => null,
            'sent_at' => now(),
        ]);

        Log::info('Stock warning queued mail written', ['lines' => $variants->count()]);
    }
}
