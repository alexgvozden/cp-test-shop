<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\SentMail;
use App\Support\MailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendOrderConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        $order = Order::with('items')->find($this->orderId);
        if (! $order) {
            return;
        }

        $alreadySent = SentMail::where('type', 'order_confirmation')
            ->where('order_id', $order->id)
            ->exists();

        if ($alreadySent) {
            return;
        }

        $mail = MailTemplate::orderConfirmation($order);

        SentMail::create([
            'type' => 'order_confirmation',
            'to_email' => $order->email,
            'to_name' => $order->customer_name,
            'subject' => $mail['subject'],
            'body' => $mail['body'],
            'order_id' => $order->id,
            'sent_at' => now(),
        ]);

        Log::info('Order confirmation sent', ['order' => $order->order_number, 'to' => $order->email]);
    }
}
