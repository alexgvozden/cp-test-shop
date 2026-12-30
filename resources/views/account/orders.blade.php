@extends('layouts.app')

@section('title', 'My orders — Alder & Ember')

@section('content')
<div class="container page-head page-head-tight">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span>My orders</span>
    </nav>
    <div class="page-head-split">
        <div>
            <h1>My orders</h1>
            <p class="page-lead">Hello {{ auth()->user()->name }}. Here are the orders you have placed with us.</p>
        </div>
        <a class="button button-secondary" href="{{ route('shop.index') }}">Shop again</a>
    </div>
</div>

<div class="container section section-tight">
    @if($orders->isEmpty())
        <div class="empty-state">
            <h2>No orders yet</h2>
            <p>When you place an order it will appear here, along with its invoice and delivery details.</p>
            <a class="button button-primary" href="{{ route('shop.index') }}">Start shopping</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Placed</th>
                        <th scope="col">Items</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="align-right">Total</th>
                        <th scope="col"><span class="sr-only">View</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td><strong>{{ $order->order_number }}</strong></td>
                            <td>{{ $order->placed_at->format('j M Y') }}</td>
                            <td>{{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }}</td>
                            <td><span class="status-badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                            <td class="align-right">{{ money($order->total_cents) }}</td>
                            <td class="align-right"><a class="text-link" href="{{ route('account.orders.show', $order) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
