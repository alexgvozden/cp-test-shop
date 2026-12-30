<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Plain-text wording for the mails the shop writes to the sent_mails table.
 */
class MailTemplate
{
    /**
     * @return array{subject: string, body: string}
     */
    public static function orderConfirmation(Order $order): array
    {
        $order->loadMissing('items');

        $lines = [
            'Hello '.$order->customer_name.',',
            '',
            'Thank you for your order '.$order->order_number.'. Here is what you ordered:',
            '',
        ];

        foreach ($order->items as $item) {
            $options = $item->variant_label.($item->grind ? ', '.$item->grind : '');
            $lines[] = '- '.$item->quantity.' x '.$item->product_name.' ('.$options.') - '.money($item->line_total_cents);
        }

        $lines[] = '';
        $lines[] = 'Subtotal: '.money($order->subtotal_cents);

        if ($order->discount_cents > 0) {
            $label = $order->discount_code ? ' ('.$order->discount_code.')' : '';
            $lines[] = 'Discount'.$label.': -'.money($order->discount_cents);
        }

        $lines[] = 'Delivery: '.($order->delivery_cents > 0 ? money($order->delivery_cents) : 'Free');
        $lines[] = 'Total: '.money($order->total_cents).' (includes VAT of '.money($order->vat_cents).')';
        $lines[] = '';
        $lines[] = 'Delivery method: '.$order->delivery_label;
        $lines[] = 'Shipping to:';
        $lines[] = '  '.$order->customer_name;
        $lines[] = '  '.$order->shipping_line1;
        if ($order->shipping_line2) {
            $lines[] = '  '.$order->shipping_line2;
        }
        $lines[] = '  '.$order->shipping_city;
        $lines[] = '  '.$order->shipping_postcode;
        $lines[] = '  '.$order->shipping_country;
        $lines[] = '';
        $lines[] = 'Payment is by invoice. Please transfer '.money($order->total_cents).' to Alder & Ember,';
        $lines[] = 'sort code 04-00-04, account 12345678, using '.$order->order_number.' as the reference.';
        $lines[] = 'We pack and post your order as soon as the payment arrives.';
        $lines[] = '';
        $lines[] = 'If you have any questions, just reply to this email.';
        $lines[] = '';
        $lines[] = 'Warm wishes,';
        $lines[] = 'The Alder & Ember team';
        $lines[] = '14 Market Lane, Bristol BS1 4QA';

        return [
            'subject' => 'Your Alder & Ember order '.$order->order_number,
            'body' => implode("\n", $lines),
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public static function orderShipped(Order $order): array
    {
        $order->loadMissing('items');

        $lines = [
            'Hello '.$order->customer_name.',',
            '',
            'Good news: your order '.$order->order_number.' is on its way.',
            '',
            'It was sent with '.$order->delivery_label.'.',
            'Shipping to:',
            '  '.$order->shipping_line1,
        ];

        if ($order->shipping_line2) {
            $lines[] = '  '.$order->shipping_line2;
        }
        $lines[] = '  '.$order->shipping_city;
        $lines[] = '  '.$order->shipping_postcode;
        $lines[] = '';
        $lines[] = 'Items in this parcel:';

        foreach ($order->items as $item) {
            $lines[] = '- '.$item->quantity.' x '.$item->product_name.' ('.$item->variant_label.')';
        }

        $lines[] = '';
        $lines[] = 'We hope you enjoy every cup.';
        $lines[] = '';
        $lines[] = 'Warm wishes,';
        $lines[] = 'The Alder & Ember team';
        $lines[] = '14 Market Lane, Bristol BS1 4QA';

        return [
            'subject' => 'Your Alder & Ember order '.$order->order_number.' has been shipped',
            'body' => implode("\n", $lines),
        ];
    }

    /**
     * @param  Collection<int, \App\Models\ProductVariant>  $variants
     * @return array{subject: string, body: string}
     */
    public static function stockWarning(Collection $variants): array
    {
        $threshold = (int) config('shop.low_stock_threshold', 5);

        $lines = [
            'Low stock report for Alder & Ember',
            '',
            'These lines are at or below '.$threshold.' in stock:',
            '',
        ];

        foreach ($variants as $variant) {
            $productName = $variant->product?->name ?? 'Product';
            $lines[] = '- '.$productName.' ('.$variant->label.', '.$variant->sku.'): '.$variant->stock.' left';
        }

        $lines[] = '';
        $lines[] = 'Update stock under Staff > Products in the shop admin.';

        return [
            'subject' => 'Low stock report: '.$variants->count().' '.($variants->count() === 1 ? 'line' : 'lines').' to reorder',
            'body' => implode("\n", $lines),
        ];
    }
}
