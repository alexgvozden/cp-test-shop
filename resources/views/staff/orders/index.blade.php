@extends('layouts.staff')

@section('title', 'Orders — Staff — Alder & Ember')

@section('content')
<div class="container staff-page">
    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Orders</h1>
        </div>
    </div>

    <div class="chip-row">
        <a class="chip {{ $status === '' ? 'is-active' : '' }}" href="{{ route('staff.orders.index', array_filter(['q' => $term])) }}">All</a>
        @foreach($statusLabels as $key => $label)
            <a class="chip {{ $status === $key ? 'is-active' : '' }}" href="{{ route('staff.orders.index', array_filter(['status' => $key, 'q' => $term])) }}">
                {{ $label }} <span class="chip-count">{{ $statusCounts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form class="filter-bar" method="GET" action="{{ route('staff.orders.index') }}">
        @if($status !== '')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <label class="sr-only" for="orders-q">Search orders</label>
        <input id="orders-q" type="search" name="q" value="{{ $term }}" placeholder="Order number, name or email">
        <button type="submit" class="button button-primary button-small">Search</button>
        @if($term !== '')
            <a class="text-link" href="{{ route('staff.orders.index', array_filter(['status' => $status])) }}">Clear</a>
        @endif
    </form>

    <div class="panel panel-flush">
        @if($orders->isEmpty())
            <p class="empty-inline">No orders match these filters.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Placed</th>
                            <th scope="col">Customer</th>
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
                                <td>{{ $order->placed_at->format('j M Y, g:ia') }}</td>
                                <td>
                                    {{ $order->customer_name }}
                                    <p class="muted small">{{ $order->email }}</p>
                                </td>
                                <td>{{ $order->items_count }}</td>
                                <td><span class="status-badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                                <td class="align-right">{{ money($order->total_cents) }}</td>
                                <td class="align-right"><a class="text-link" href="{{ route('staff.orders.show', $order) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="pagination-wrap">{{ $orders->links() }}</div>
</div>
@endsection
