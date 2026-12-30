<?php

namespace App\Services;

use App\Models\DiscountCode;
use App\Models\ProductVariant;
use App\Support\Pricing;
use Illuminate\Contracts\Session\Session;

class CartService
{
    public function __construct(private readonly Session $session) {}

    /** @return array<string, array{variant_id: int, grind: ?string, qty: int}> */
    public function rawItems(): array
    {
        $items = $this->session->get('cart.items', []);

        return is_array($items) ? $items : [];
    }

    public static function rowKey(int $variantId, ?string $grind): string
    {
        return $variantId.':'.($grind ?? '');
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function add(int $variantId, int $qty, ?string $grind = null): array
    {
        $variant = ProductVariant::with('product')->find($variantId);
        if (! $variant || ! $variant->product || ! $variant->product->is_active) {
            return ['ok' => false, 'message' => 'That product is not available.'];
        }

        $product = $variant->product;
        if ($product->hasGrindChoice()) {
            if ($grind === null || $grind === '' || ! in_array($grind, $product->grindChoices(), true)) {
                return ['ok' => false, 'message' => 'Please choose a grind for '.$product->name.'.'];
            }
        } else {
            $grind = null;
        }

        if ($variant->stock < 1) {
            return ['ok' => false, 'message' => $product->name.' ('.$variant->label.') is sold out.'];
        }

        $qty = max(1, $qty);
        $key = self::rowKey($variant->id, $grind);
        $items = $this->rawItems();
        $existing = $items[$key]['qty'] ?? 0;
        $wanted = $existing + $qty;
        $newQty = min($wanted, $variant->stock);

        $items[$key] = ['variant_id' => $variant->id, 'grind' => $grind, 'qty' => $newQty];
        $this->session->put('cart.items', $items);

        if ($newQty < $wanted) {
            return ['ok' => true, 'message' => 'Only '.$variant->stock.' of '.$product->name.' ('.$variant->label.') available; your cart was updated.'];
        }

        return ['ok' => true, 'message' => $product->name.' ('.$variant->label.') added to your cart.'];
    }

    /**
     * Update quantities from the cart form. Rows keyed by row key; a quantity of 0 removes the row.
     *
     * @param  array<string, mixed>  $quantities
     * @return array<int, string>  notices for the customer
     */
    public function updateQuantities(array $quantities): array
    {
        $items = $this->rawItems();
        $notices = [];

        foreach ($quantities as $key => $qty) {
            if (! isset($items[$key])) {
                continue;
            }

            $qty = (int) $qty;
            if ($qty <= 0) {
                unset($items[$key]);

                continue;
            }

            $variant = ProductVariant::with('product')->find($items[$key]['variant_id']);
            if (! $variant || ! $variant->product || ! $variant->product->is_active) {
                unset($items[$key]);
                $notices[] = 'An item in your cart is no longer available and was removed.';

                continue;
            }

            if ($qty > $variant->stock) {
                $qty = $variant->stock;
                $notices[] = 'Only '.$variant->stock.' of '.$variant->product->name.' ('.$variant->label.') available; quantity adjusted.';
            }

            if ($qty <= 0) {
                unset($items[$key]);
                $notices[] = $variant->product->name.' ('.$variant->label.') is sold out and was removed.';

                continue;
            }

            $items[$key]['qty'] = $qty;
        }

        $this->session->put('cart.items', $items);

        return $notices;
    }

    public function remove(string $key): void
    {
        $items = $this->rawItems();
        unset($items[$key]);
        $this->session->put('cart.items', $items);
    }

    public function clear(): void
    {
        $this->session->forget(['cart.items', 'cart.discount']);
    }

    /**
     * Resolve the session rows against current products, prices and stock.
     *
     * @return array<int, array<string, mixed>>
     */
    public function items(): array
    {
        $raw = $this->rawItems();
        if ($raw === []) {
            return [];
        }

        $variantIds = array_values(array_unique(array_map(fn ($row) => (int) $row['variant_id'], $raw)));
        $variants = ProductVariant::with('product')->whereIn('id', $variantIds)->get()->keyBy('id');

        $lines = [];
        foreach ($raw as $key => $row) {
            $variant = $variants->get((int) $row['variant_id']);
            if (! $variant || ! $variant->product || ! $variant->product->is_active) {
                continue;
            }

            $qty = min(max(0, (int) $row['qty']), $variant->stock);
            $lines[] = [
                'key' => (string) $key,
                'variant' => $variant,
                'product' => $variant->product,
                'grind' => $row['grind'] ?? null,
                'qty' => $qty,
                'stock' => $variant->stock,
                'unit_price_cents' => $variant->price_cents,
                'line_total_cents' => $variant->price_cents * $qty,
                'available' => $qty > 0,
            ];
        }

        return $lines;
    }

    public function count(): int
    {
        return array_sum(array_column($this->items(), 'qty'));
    }

    public function subtotalCents(): int
    {
        return array_sum(array_column($this->items(), 'line_total_cents'));
    }

    public function hasUnavailableItems(): bool
    {
        foreach ($this->items() as $line) {
            if (! $line['available']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function applyDiscount(string $code): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['ok' => false, 'message' => 'Enter a discount code.'];
        }

        $discount = DiscountCode::where('code', $code)->first();
        if (! $discount) {
            return ['ok' => false, 'message' => 'That discount code was not found.'];
        }
        if (! $discount->is_active) {
            return ['ok' => false, 'message' => 'That discount code is not active.'];
        }
        if ($discount->isExpired()) {
            return ['ok' => false, 'message' => 'That discount code has expired.'];
        }

        $subtotal = $this->subtotalCents();
        if ($subtotal < $discount->min_order_cents) {
            return ['ok' => false, 'message' => 'Code '.$code.' needs an order of at least '.money($discount->min_order_cents).'.'];
        }

        $this->session->put('cart.discount', $code);

        return ['ok' => true, 'message' => 'Discount code '.$code.' applied.'];
    }

    public function removeDiscount(): void
    {
        $this->session->forget('cart.discount');
    }

    /**
     * The discount code saved in the session, checked against the current cart.
     *
     * @return array{code: ?DiscountCode, amount_cents: int, error: ?string}
     */
    public function discount(): array
    {
        $saved = $this->session->get('cart.discount');
        if (! $saved) {
            return ['code' => null, 'amount_cents' => 0, 'error' => null];
        }

        $discount = DiscountCode::where('code', $saved)->first();
        if (! $discount || ! $discount->isAvailable()) {
            return ['code' => null, 'amount_cents' => 0, 'error' => 'Discount code '.$saved.' is no longer valid. Please remove it.'];
        }

        $subtotal = $this->subtotalCents();
        if ($subtotal < $discount->min_order_cents) {
            return ['code' => null, 'amount_cents' => 0, 'error' => 'Code '.$discount->code.' needs an order of at least '.money($discount->min_order_cents).'.'];
        }

        return ['code' => $discount, 'amount_cents' => $discount->discountFor($subtotal), 'error' => null];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(string $deliveryMethod = 'standard'): array
    {
        $subtotal = $this->subtotalCents();
        $discount = $this->discount();
        $discountCents = $discount['amount_cents'];
        $discounted = max(0, $subtotal - $discountCents);
        $deliveryCents = Pricing::deliveryCents($deliveryMethod, $discounted);
        $total = $discounted + $deliveryCents;
        $threshold = (int) config('shop.free_delivery_threshold_cents', 4000);

        return [
            'subtotal_cents' => $subtotal,
            'discount_cents' => $discountCents,
            'discount_code' => $discount['code'],
            'discount_error' => $discount['error'],
            'discounted_subtotal_cents' => $discounted,
            'delivery_method' => $deliveryMethod,
            'delivery_cents' => $deliveryCents,
            'total_cents' => $total,
            'vat_cents' => Pricing::vatIncluded($total),
            'free_delivery_threshold_cents' => $threshold,
            'free_delivery_remaining_cents' => max(0, $threshold - $discounted),
            'free_standard_delivery' => $subtotal > 0 && Pricing::deliveryCents('standard', $discounted) === 0,
        ];
    }
}
