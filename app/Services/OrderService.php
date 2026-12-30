<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Jobs\SendOrderConfirmation;
use App\Jobs\SendOrderShipped;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Pricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(private readonly CartService $cart) {}

    /**
     * Place an order from the current cart. Prices, discount and stock are
     * re-checked inside a transaction with row locks, so two people buying
     * the last item at the same moment cannot take stock below zero.
     *
     * @param  array<string, mixed>  $data  validated checkout fields
     */
    public function placeOrder(array $data, ?User $user): Order
    {
        $items = $this->cart->items();
        if ($items === []) {
            throw new CheckoutException('Your cart is empty.');
        }

        foreach ($items as $item) {
            if (! $item['available']) {
                throw new CheckoutException($item['product']->name.' ('.$item['variant']->label.') is sold out. Please remove it from your cart.');
            }
        }

        $method = $data['delivery_method'] ?? 'standard';
        if (! in_array($method, ['standard', 'express'], true)) {
            throw new CheckoutException('Please choose a delivery method.');
        }

        $savedCode = $this->cart->discount()['code']?->code;
        $variantIds = collect($items)->pluck('variant.id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

        $order = DB::transaction(function () use ($items, $data, $user, $method, $savedCode, $variantIds): Order {
            /** @var \Illuminate\Support\Collection<int, ProductVariant> $variants */
            $variants = ProductVariant::with('product')
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $lines = [];
            $decrements = [];

            foreach ($items as $item) {
                /** @var ProductVariant|null $variant */
                $variant = $variants->get((int) $item['variant']->id);
                if (! $variant || ! $variant->product || ! $variant->product->is_active) {
                    throw new CheckoutException($item['product']->name.' is no longer available. Please review your cart.');
                }

                $grind = $item['grind'];
                if ($variant->product->hasGrindChoice()) {
                    if (! in_array($grind, $variant->product->grindChoices(), true)) {
                        throw new CheckoutException('Please choose a grind for '.$variant->product->name.'.');
                    }
                } else {
                    $grind = null;
                }

                $qty = (int) $item['qty'];
                if ($qty < 1 || $variant->stock < $qty) {
                    $left = $variant->stock;
                    throw new CheckoutException(
                        $left > 0
                            ? 'Sorry, only '.$left.' of '.$variant->product->name.' ('.$variant->label.') left. Please update your cart.'
                            : 'Sorry, '.$variant->product->name.' ('.$variant->label.') has just sold out. Please update your cart.'
                    );
                }

                $lineTotal = $variant->price_cents * $qty;
                $subtotal += $lineTotal;
                $lines[] = [
                    'product_id' => $variant->product->id,
                    'variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->label,
                    'grind' => $grind,
                    'sku' => $variant->sku,
                    'image' => $variant->product->image,
                    'unit_price_cents' => $variant->price_cents,
                    'quantity' => $qty,
                    'line_total_cents' => $lineTotal,
                ];
                $decrements[$variant->id] = ['variant' => $variant, 'qty' => $qty];
            }

            $discount = null;
            $discountCents = 0;
            if ($savedCode !== null) {
                $discount = DiscountCode::where('code', $savedCode)->lockForUpdate()->first();
                if (! $discount || ! $discount->isAvailable()) {
                    throw new CheckoutException('Discount code '.$savedCode.' is no longer valid. Please remove it and try again.');
                }
                if ($subtotal < $discount->min_order_cents) {
                    throw new CheckoutException('Code '.$discount->code.' needs an order of at least '.money($discount->min_order_cents).'.');
                }
                $discountCents = $discount->discountFor($subtotal);
            }

            $discounted = max(0, $subtotal - $discountCents);
            $deliveryCents = Pricing::deliveryCents($method, $discounted);
            $totalCents = $discounted + $deliveryCents;
            $vatCents = Pricing::vatIncluded($totalCents);
            $now = now();

            $order = Order::create([
                'order_number' => 'pending-'.Str::random(24),
                'user_id' => $user?->id,
                'email' => $data['email'],
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'] ?? null,
                'shipping_line1' => $data['shipping_line1'],
                'shipping_line2' => $data['shipping_line2'] ?? null,
                'shipping_city' => $data['shipping_city'],
                'shipping_postcode' => $data['shipping_postcode'],
                'shipping_country' => $data['shipping_country'] ?? 'United Kingdom',
                'delivery_method' => $method,
                'delivery_label' => Pricing::deliveryLabel($method),
                'subtotal_cents' => $subtotal,
                'discount_cents' => $discountCents,
                'delivery_cents' => $deliveryCents,
                'total_cents' => $totalCents,
                'vat_cents' => $vatCents,
                'discount_code' => $discount?->code,
                'status' => Order::STATUS_PENDING,
                'placed_at' => $now,
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            foreach ($decrements as $entry) {
                $entry['variant']->stock -= $entry['qty'];
                $entry['variant']->save();
            }

            if ($discount) {
                $discount->increment('used_count');
            }

            $order->update(['order_number' => 'AE-'.(10000 + $order->id)]);

            return $order;
        });

        $this->cart->clear();

        SendOrderConfirmation::dispatch($order->id);

        return $order->fresh(['items']);
    }

    /**
     * Move an order to a new status, restocking when it is cancelled.
     */
    public function updateStatus(Order $order, string $newStatus): Order
    {
        $updated = DB::transaction(function () use ($order, $newStatus): Order {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($newStatus)) {
                throw new CheckoutException(
                    'An order that is '.strtolower($locked->statusLabel()).' cannot be changed to '.strtolower(Order::STATUS_LABELS[$newStatus] ?? $newStatus).'.'
                );
            }

            $now = now();
            $updates = ['status' => $newStatus];

            if ($newStatus === Order::STATUS_PAID) {
                $updates['paid_at'] = $now;
            } elseif ($newStatus === Order::STATUS_SHIPPED) {
                $updates['shipped_at'] = $now;
            } elseif ($newStatus === Order::STATUS_DELIVERED) {
                $updates['delivered_at'] = $now;
            } elseif ($newStatus === Order::STATUS_CANCELLED) {
                $updates['cancelled_at'] = $now;

                $byVariant = $locked->items()
                    ->whereNotNull('variant_id')
                    ->get()
                    ->groupBy('variant_id');

                $variantIds = $byVariant->keys()->map(fn ($id) => (int) $id)->sort()->values()->all();
                $variants = ProductVariant::whereIn('id', $variantIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($byVariant as $variantId => $rows) {
                    $variant = $variants->get((int) $variantId);
                    if ($variant) {
                        $variant->stock += (int) $rows->sum('quantity');
                        $variant->save();
                    }
                }
            }

            $locked->update($updates);

            return $locked->fresh();
        });

        if ($newStatus === Order::STATUS_SHIPPED) {
            SendOrderShipped::dispatch($updated->id);
        }

        return $updated;
    }
}
