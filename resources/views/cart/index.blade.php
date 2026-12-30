@extends('layouts.app')

@section('title', 'Your basket — Alder & Ember')

@section('content')
<div class="container page-head page-head-tight">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span>Basket</span>
    </nav>
    <h1>Your basket</h1>
</div>

<div class="container cart-layout">
    @if(count($lines) === 0)
        <div class="empty-state">
            <h2>Your basket is empty</h2>
            <p>Have a look at the coffee, tea and gear in the shop and add something you fancy.</p>
            <a class="button button-primary" href="{{ route('shop.index') }}">Start shopping</a>
        </div>
    @else
        <div class="cart-main">
            <form method="POST" action="{{ route('cart.update') }}" class="cart-form">
                @csrf
                <div class="table-wrap">
                    <table class="table cart-table">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Price</th>
                                <th scope="col">Quantity</th>
                                <th scope="col" class="align-right">Total</th>
                                <th scope="col"><span class="sr-only">Remove</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lines as $line)
                                <tr>
                                    <td>
                                        <div class="cart-item">
                                            <img src="{{ $line['product']->imageUrl() }}" alt="" width="72" height="54" loading="lazy">
                                            <div>
                                                <a class="cart-item-name" href="{{ route('product.show', $line['product']) }}">{{ $line['product']->name }}</a>
                                                <p class="cart-item-meta">
                                                    {{ $line['variant']->label }}@if($line['grind']) · {{ $line['grind'] }}@endif
                                                </p>
                                                @if(! $line['available'])
                                                    <p class="stock-warning">Sold out — please remove this item.</p>
                                                @elseif($line['stock'] <= 5)
                                                    <p class="stock-warning">Only {{ $line['stock'] }} left</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ money($line['unit_price_cents']) }}</td>
                                    <td>
                                        <label class="sr-only" for="qty-{{ $loop->index }}">Quantity for {{ $line['product']->name }}</label>
                                        <input class="qty-input" id="qty-{{ $loop->index }}" type="number" name="quantities[{{ $line['key'] }}]" value="{{ $line['qty'] }}" min="0" max="{{ max(1, $line['stock']) }}" inputmode="numeric">
                                    </td>
                                    <td class="align-right"><strong>{{ money($line['line_total_cents']) }}</strong></td>
                                    <td class="align-right">
                                        <button type="submit" class="link-button" form="remove-{{ $loop->index }}">Remove</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="cart-form-actions">
                    <a class="text-link" href="{{ route('shop.index') }}">&larr; Continue shopping</a>
                    <button type="submit" class="button button-secondary">Update basket</button>
                </div>
            </form>

            @foreach($lines as $line)
                <form id="remove-{{ $loop->index }}" method="POST" action="{{ route('cart.remove') }}" class="hidden-form">
                    @csrf
                    <input type="hidden" name="key" value="{{ $line['key'] }}">
                </form>
            @endforeach
        </div>

        <aside class="order-summary" aria-label="Order summary">
            <h2>Order summary</h2>

            @if($summary['discount_code'])
                <div class="discount-applied">
                    <div>
                        <strong>{{ $summary['discount_code']->code }}</strong>
                        <span class="muted small">{{ $summary['discount_code']->description() }}</span>
                    </div>
                    <form method="POST" action="{{ route('cart.discount.remove') }}">
                        @csrf
                        <button type="submit" class="link-button">Remove</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('cart.discount') }}" class="discount-form">
                    @csrf
                    <label class="form-label" for="discount-code">Discount code</label>
                    <div class="input-row">
                        <input id="discount-code" type="text" name="code" value="{{ old('code') }}" placeholder="e.g. WELCOME10" maxlength="40" autocomplete="off">
                        <button type="submit" class="button button-secondary">Apply</button>
                    </div>
                </form>
            @endif

            @if($summary['discount_error'])
                <p class="stock-warning">{{ $summary['discount_error'] }}</p>
            @endif

            <dl class="totals">
                <div><dt>Subtotal</dt><dd>{{ money($summary['subtotal_cents']) }}</dd></div>
                @if($summary['discount_cents'] > 0)
                    <div class="totals-discount"><dt>Discount</dt><dd>-{{ money($summary['discount_cents']) }}</dd></div>
                @endif
                <div>
                    <dt>Standard delivery</dt>
                    <dd>{{ $summary['delivery_cents'] > 0 ? money($summary['delivery_cents']) : 'Free' }}</dd>
                </div>
                <div class="totals-total"><dt>Total</dt><dd>{{ money($summary['total_cents']) }}</dd></div>
                <div class="totals-vat"><dt>Includes VAT ({{ config('shop.vat_rate') }}%)</dt><dd>{{ money($summary['vat_cents']) }}</dd></div>
            </dl>

            @if($summary['free_standard_delivery'])
                <p class="delivery-note">You have free standard UK delivery on this order.</p>
            @elseif($summary['free_delivery_remaining_cents'] > 0)
                <p class="delivery-note">Add {{ money($summary['free_delivery_remaining_cents']) }} more for free standard UK delivery.</p>
                <div class="progress" aria-hidden="true"><span style="width: {{ min(100, (int) round($summary['discounted_subtotal_cents'] / max(1, $summary['free_delivery_threshold_cents']) * 100)) }}%"></span></div>
            @endif

            @if(cart()->hasUnavailableItems())
                <p class="stock-warning">Please remove the sold-out items before checking out.</p>
            @else
                <a class="button button-primary button-wide" href="{{ route('checkout.show') }}">Proceed to checkout</a>
            @endif
            <p class="muted small">Pay on invoice — no card needed. Prices include VAT.</p>
        </aside>
    @endif
</div>
@endsection
