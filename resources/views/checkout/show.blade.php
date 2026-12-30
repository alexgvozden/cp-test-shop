@extends('layouts.app')

@section('title', 'Checkout — Alder & Ember')

@section('content')
@php
    $discounted = $summary['discounted_subtotal_cents'];
    $deliveryOptions = [
        'standard' => [
            'label' => 'Standard delivery',
            'description' => '3–5 working days',
            'cents' => \App\Support\Pricing::deliveryCents('standard', $discounted),
        ],
        'express' => [
            'label' => 'Express delivery',
            'description' => '1–2 working days',
            'cents' => \App\Support\Pricing::deliveryCents('express', $discounted),
        ],
    ];
    $selectedMethod = $defaults['delivery_method'];
    $selectedDelivery = $deliveryOptions[$selectedMethod]['cents'] ?? $deliveryOptions['standard']['cents'];
    $selectedTotal = $discounted + $selectedDelivery;
    $selectedVat = \App\Support\Pricing::vatIncluded($selectedTotal);
@endphp

<div class="container page-head page-head-tight">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('cart.index') }}">Basket</a>
        <span aria-hidden="true">/</span>
        <span>Checkout</span>
    </nav>
    <h1>Checkout</h1>
    <p class="page-lead">Order as a guest, or <a href="{{ route('login') }}">sign in</a> to save this address for next time.</p>
</div>

<div class="container checkout-layout">
    <form method="POST" action="{{ route('checkout.store') }}" class="checkout-form" id="checkout-form" novalidate>
        @csrf

        <section class="form-card">
            <h2>Contact details</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="email">Email address</label>
                    <input id="email" type="email" name="email" value="{{ $defaults['email'] }}" required autocomplete="email" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label" for="customer_name">Full name</label>
                    <input id="customer_name" type="text" name="customer_name" value="{{ $defaults['customer_name'] }}" required autocomplete="name" maxlength="120">
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Phone <span class="muted">(optional, for delivery updates)</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ $defaults['phone'] }}" autocomplete="tel" maxlength="40">
                </div>
            </div>
        </section>

        <section class="form-card">
            <h2>Delivery address</h2>
            <div class="form-grid">
                <div class="form-group form-grid-full">
                    <label class="form-label" for="shipping_line1">Address line 1</label>
                    <input id="shipping_line1" type="text" name="shipping_line1" value="{{ $defaults['shipping_line1'] }}" required autocomplete="address-line1" maxlength="255">
                </div>
                <div class="form-group form-grid-full">
                    <label class="form-label" for="shipping_line2">Address line 2 <span class="muted">(optional)</span></label>
                    <input id="shipping_line2" type="text" name="shipping_line2" value="{{ $defaults['shipping_line2'] }}" autocomplete="address-line2" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label" for="shipping_city">Town or city</label>
                    <input id="shipping_city" type="text" name="shipping_city" value="{{ $defaults['shipping_city'] }}" required autocomplete="address-level2" maxlength="100">
                </div>
                <div class="form-group">
                    <label class="form-label" for="shipping_postcode">Postcode</label>
                    <input id="shipping_postcode" type="text" name="shipping_postcode" value="{{ $defaults['shipping_postcode'] }}" required autocomplete="postal-code" maxlength="20">
                </div>
                <div class="form-group">
                    <label class="form-label" for="shipping_country">Country</label>
                    <input id="shipping_country" type="text" name="shipping_country" value="{{ $defaults['shipping_country'] }}" required autocomplete="country-name" maxlength="80">
                </div>
            </div>
        </section>

        <section class="form-card">
            <h2>Delivery method</h2>
            <div class="delivery-options">
                @foreach($deliveryOptions as $key => $option)
                    <label class="delivery-option">
                        <input type="radio" name="delivery_method" value="{{ $key }}"
                            data-delivery-cents="{{ $option['cents'] }}"
                            data-total-cents="{{ $discounted + $option['cents'] }}"
                            data-vat-cents="{{ \App\Support\Pricing::vatIncluded($discounted + $option['cents']) }}"
                            @checked($selectedMethod === $key)>
                        <span class="delivery-option-main">
                            <strong>{{ $option['label'] }}</strong>
                            <span>{{ $option['description'] }}</span>
                        </span>
                        <span class="delivery-option-price">{{ $option['cents'] > 0 ? money($option['cents']) : 'Free' }}</span>
                    </label>
                @endforeach
            </div>
            <p class="muted small">Standard UK delivery is free on orders over £40 after any discount.</p>
        </section>

        <section class="form-card">
            <h2>Payment</h2>
            <div class="invoice-box">
                <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 9h8M8 13h8M8 17h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <div>
                    <strong>Pay on invoice</strong>
                    <p>Place your order now and we will send an invoice with it. Pay by bank transfer using your order number as the reference, and we will pack and post your order as soon as it arrives. No card details needed.</p>
                </div>
            </div>
        </section>

        <button type="submit" class="button button-primary button-wide button-large">Place order</button>
        <p class="muted small center">By placing your order you agree to pay the invoice within 14 days.</p>
    </form>

    <aside class="order-summary checkout-summary" aria-label="Order summary">
        <h2>Your order</h2>
        <ul class="summary-lines">
            @foreach($lines as $line)
                <li>
                    <img src="{{ $line['product']->imageUrl() }}" alt="" width="48" height="36" loading="lazy">
                    <span class="summary-line-name">
                        {{ $line['product']->name }}
                        <small>{{ $line['variant']->label }}@if($line['grind']) · {{ $line['grind'] }}@endif · × {{ $line['qty'] }}</small>
                    </span>
                    <span>{{ money($line['line_total_cents']) }}</span>
                </li>
            @endforeach
        </ul>

        <dl class="totals">
            <div><dt>Subtotal</dt><dd>{{ money($summary['subtotal_cents']) }}</dd></div>
            @if($summary['discount_cents'] > 0)
                <div class="totals-discount"><dt>Discount @if($summary['discount_code'])({{ $summary['discount_code']->code }})@endif</dt><dd>-{{ money($summary['discount_cents']) }}</dd></div>
            @endif
            <div><dt>Delivery</dt><dd id="summary-delivery">{{ $selectedDelivery > 0 ? money($selectedDelivery) : 'Free' }}</dd></div>
            <div class="totals-total"><dt>Total</dt><dd id="summary-total">{{ money($selectedTotal) }}</dd></div>
            <div class="totals-vat"><dt>Includes VAT ({{ config('shop.vat_rate') }}%)</dt><dd id="summary-vat">{{ money($selectedVat) }}</dd></div>
        </dl>
        <p class="muted small">All prices in pounds sterling. Your order keeps the prices shown here.</p>
        <a class="text-link" href="{{ route('cart.index') }}">&larr; Edit basket</a>
    </aside>
</div>
@endsection

@push('head')
<script>
(function () {
    var radios = document.querySelectorAll('input[name="delivery_method"]');
    var delivery = document.getElementById('summary-delivery');
    var total = document.getElementById('summary-total');
    var vat = document.getElementById('summary-vat');

    function pounds(cents) {
        return '£' + (cents / 100).toFixed(2);
    }

    function update() {
        var checked = document.querySelector('input[name="delivery_method"]:checked');
        if (!checked) { return; }
        var deliveryCents = Number(checked.dataset.deliveryCents);
        if (delivery) { delivery.textContent = deliveryCents > 0 ? pounds(deliveryCents) : 'Free'; }
        if (total) { total.textContent = pounds(Number(checked.dataset.totalCents)); }
        if (vat) { vat.textContent = pounds(Number(checked.dataset.vatCents)); }
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', update);
    });
})();
</script>
@endpush
