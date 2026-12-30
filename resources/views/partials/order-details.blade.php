@php
    $statusClasses = [
        'pending' => 'status-pending',
        'paid' => 'status-paid',
        'shipped' => 'status-shipped',
        'delivered' => 'status-delivered',
        'cancelled' => 'status-cancelled',
    ];
@endphp

<div class="order-card">
    <div class="order-card-head">
        <div>
            <p class="eyebrow">Order</p>
            <h2>{{ $order->order_number }}</h2>
            <p class="muted">Placed {{ $order->placed_at->format('j F Y \a\t g:ia') }}</p>
        </div>
        <span class="status-badge {{ $statusClasses[$order->status] ?? '' }}">{{ $order->statusLabel() }}</span>
    </div>

    <div class="table-wrap">
        <table class="table order-items-table">
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col">Qty</th>
                    <th scope="col" class="align-right">Unit price</th>
                    <th scope="col" class="align-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <div class="cart-item">
                                @if($item->image)
                                    <img src="{{ asset('images/products/'.$item->image) }}" alt="" width="64" height="48" loading="lazy">
                                @endif
                                <div>
                                    <strong>{{ $item->product_name }}</strong>
                                    <p class="cart-item-meta">{{ $item->variant_label }}@if($item->grind) · {{ $item->grind }}@endif</p>
                                    <p class="cart-item-meta">SKU {{ $item->sku }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td class="align-right">{{ money($item->unit_price_cents) }}</td>
                        <td class="align-right"><strong>{{ money($item->line_total_cents) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="order-card-grid">
        <div class="order-info">
            <h3>Delivery details</h3>
            <p>
                <strong>{{ $order->customer_name }}</strong><br>
                {{ $order->shipping_line1 }}<br>
                @if($order->shipping_line2){{ $order->shipping_line2 }}<br>@endif
                {{ $order->shipping_city }}<br>
                {{ $order->shipping_postcode }}<br>
                {{ $order->shipping_country }}
            </p>
            <p class="muted">Email: {{ $order->email }}@if($order->phone)<br>Phone: {{ $order->phone }}@endif</p>
            <p><strong>{{ $order->delivery_label }}</strong></p>
            @if($order->status === \App\Models\Order::STATUS_CANCELLED)
                <p class="stock-warning">This order was cancelled{{ $order->cancelled_at ? ' on '.$order->cancelled_at->format('j F Y') : '' }}.</p>
            @endif
        </div>

        <div class="order-totals">
            <dl class="totals">
                <div><dt>Subtotal</dt><dd>{{ money($order->subtotal_cents) }}</dd></div>
                @if($order->discount_cents > 0)
                    <div class="totals-discount">
                        <dt>Discount @if($order->discount_code)({{ $order->discount_code }})@endif</dt>
                        <dd>-{{ money($order->discount_cents) }}</dd>
                    </div>
                @endif
                <div><dt>Delivery</dt><dd>{{ $order->delivery_cents > 0 ? money($order->delivery_cents) : 'Free' }}</dd></div>
                <div class="totals-total"><dt>Total</dt><dd>{{ money($order->total_cents) }}</dd></div>
                <div class="totals-vat"><dt>VAT included ({{ config('shop.vat_rate') }}%)</dt><dd>{{ money($order->vat_cents) }}</dd></div>
                <div class="totals-vat"><dt>Net of VAT</dt><dd>{{ money($order->netCents()) }}</dd></div>
            </dl>
        </div>
    </div>

    @if($order->status === \App\Models\Order::STATUS_PENDING)
        <div class="invoice-box invoice-box-small">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 9h8M8 13h8M8 17h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <div>
                <strong>Paying by invoice</strong>
                <p>Please transfer {{ money($order->total_cents) }} to Alder &amp; Ember, sort code 04-00-04, account 12345678, with <strong>{{ $order->order_number }}</strong> as the reference. We pack and post your order as soon as the payment comes through.</p>
            </div>
        </div>
    @endif
</div>
