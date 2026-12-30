@extends('layouts.staff')

@section('title', 'Staff dashboard — Alder & Ember')

@section('content')
<div class="container staff-page">
    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Dashboard</h1>
        </div>
        <p class="muted">Today is {{ now()->format('l j F Y') }}</p>
    </div>

    <div class="stat-grid">
        <a class="stat-card" href="{{ route('staff.orders.index', ['status' => 'pending']) }}">
            <span class="stat-label">Awaiting payment</span>
            <strong class="stat-value">{{ $pendingCount }}</strong>
            <span class="stat-note">Invoices to check before shipping</span>
        </a>
        <a class="stat-card" href="{{ route('staff.orders.index', ['status' => 'paid']) }}">
            <span class="stat-label">Paid, to pack</span>
            <strong class="stat-value">{{ $toShipCount }}</strong>
            <span class="stat-note">Mark as shipped when posted</span>
        </a>
        <a class="stat-card" href="{{ route('staff.products.index', ['low' => 1]) }}">
            <span class="stat-label">Low stock lines</span>
            <strong class="stat-value">{{ $lowStockCount }}</strong>
            <span class="stat-note">{{ $threshold }} or fewer left</span>
        </a>
        <a class="stat-card" href="{{ route('staff.orders.index') }}">
            <span class="stat-label">Orders this month</span>
            <strong class="stat-value">{{ $monthOrders }}</strong>
            <span class="stat-note">{{ money($monthTakings) }} paid or delivered</span>
        </a>
    </div>

    <div class="staff-columns">
        <section class="panel">
            <div class="panel-head">
                <h2>Low stock</h2>
                <a class="text-link" href="{{ route('staff.products.index', ['low' => 1]) }}">All low stock &rarr;</a>
            </div>
            @if($lowStock->isEmpty())
                <p class="muted">Everything is above the low stock level.</p>
            @else
                <div class="table-wrap">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col">Option</th>
                                <th scope="col">SKU</th>
                                <th scope="col" class="align-right">Left</th>
                                <th scope="col"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lowStock as $variant)
                                <tr>
                                    <td>{{ $variant->product?->name ?? 'Deleted product' }}</td>
                                    <td>{{ $variant->label }}</td>
                                    <td><code>{{ $variant->sku }}</code></td>
                                    <td class="align-right"><strong class="{{ $variant->stock === 0 ? 'text-danger' : '' }}">{{ $variant->stock }}</strong></td>
                                    <td class="align-right">
                                        @if($variant->product)
                                            <a class="text-link" href="{{ route('staff.products.edit', $variant->product) }}">Edit</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Latest orders</h2>
                <a class="text-link" href="{{ route('staff.orders.index') }}">All orders &rarr;</a>
            </div>
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="align-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentOrders as $order)
                            <tr>
                                <td>
                                    <a class="text-link" href="{{ route('staff.orders.show', $order) }}">{{ $order->order_number }}</a>
                                    <p class="muted small">{{ $order->placed_at->format('j M, g:ia') }} · {{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }}</p>
                                </td>
                                <td>{{ $order->customer_name }}</td>
                                <td><span class="status-badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                                <td class="align-right">{{ money($order->total_cents) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Recently sent mails</h2>
            <a class="text-link" href="{{ route('staff.mails.index') }}">All sent mails &rarr;</a>
        </div>
        @if($recentMails->isEmpty())
            <p class="muted">No mails have been sent yet.</p>
        @else
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead>
                        <tr>
                            <th scope="col">Sent</th>
                            <th scope="col">Type</th>
                            <th scope="col">To</th>
                            <th scope="col">Subject</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentMails as $mail)
                            <tr>
                                <td>{{ $mail->sent_at->format('j M, g:ia') }}</td>
                                <td>{{ $mail->typeLabel() }}</td>
                                <td>{{ $mail->to_email }}</td>
                                <td>{{ $mail->subject }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
