@extends('layouts.app')

@section('title', 'Order '.$order->order_number.' — Alder & Ember')

@section('content')
@if($justPlaced)
    <section class="thank-you">
        <div class="container thank-you-inner">
            <span class="thank-you-mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="52" height="52"><circle cx="24" cy="24" r="23" fill="#e0873f"/><path d="M14 24.5l6.5 6.5L34 17.5" fill="none" stroke="#fff8ec" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <p class="eyebrow">Order confirmed</p>
            <h1>Thank you, {{ \Illuminate\Support\Str::of($order->customer_name)->before(' ') }}.</h1>
            <p class="page-lead">Your order number is <strong>{{ $order->order_number }}</strong>. We have sent a confirmation to <strong>{{ $order->email }}</strong> with the invoice and payment details.</p>
            <div class="thank-you-actions">
                <a class="button button-primary" href="{{ route('shop.index') }}">Continue shopping</a>
                @auth
                    @if($order->user_id === auth()->id())
                        <a class="button button-secondary" href="{{ route('account.orders') }}">View my orders</a>
                    @endif
                @endauth
            </div>
        </div>
    </section>
@endif

<div class="container section {{ $justPlaced ? 'section-tight' : 'page-head-tight' }}">
    @unless($justPlaced)
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ auth()->user()?->is_staff ? route('staff.orders.show', $order) : route('account.orders') }}">{{ auth()->user()?->is_staff ? 'Orders' : 'My orders' }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $order->order_number }}</span>
        </nav>
    @endunless

    @include('partials.order-details', ['order' => $order])

    <div class="order-actions">
        @if(auth()->user()?->is_staff)
            <a class="text-link" href="{{ route('staff.orders.show', $order) }}">&larr; Back to staff order</a>
        @elseif(auth()->check())
            <a class="text-link" href="{{ route('account.orders') }}">&larr; Back to my orders</a>
        @endif
        <a class="text-link" href="{{ route('shop.index') }}">Continue shopping &rarr;</a>
    </div>
</div>
@endsection
