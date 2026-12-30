@extends('layouts.staff')

@section('title', 'Order '.$order->order_number.' — Staff — Alder & Ember')

@section('content')
<div class="container staff-page">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('staff.orders.index') }}">Orders</a>
        <span aria-hidden="true">/</span>
        <span>{{ $order->order_number }}</span>
    </nav>

    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Order {{ $order->order_number }}</h1>
        </div>
        <a class="text-link" href="{{ route('account.orders.show', $order) }}">Customer view &rarr;</a>
    </div>

    @include('partials.order-details', ['order' => $order])

    <section class="panel">
        <h2>Customer</h2>
        <dl class="meta-list">
            <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $order->email }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $order->phone ?: 'Not given' }}</dd></div>
            <div><dt>Account</dt><dd>{{ $order->user->name }} <span class="muted">({{ $order->user->email }})</span></dd></div>
            <div><dt>Customer since</dt><dd>{{ $order->user->created_at->format('j F Y') }}</dd></div>
            <div><dt>Orders placed</dt><dd>{{ $order->user->orders()->count() }}</dd></div>
        </dl>
    </section>

    <div class="staff-columns">
        <section class="panel">
            <h2>Change status</h2>
            @php $nextStatuses = $order->nextStatuses(); @endphp
            @if(count($nextStatuses) === 0)
                <p class="muted">This order is {{ strtolower($order->statusLabel()) }}. It cannot be changed further.</p>
            @else
                <p class="muted">Currently <strong>{{ $order->statusLabel() }}</strong>. Moving to shipped sends the customer a “sent” mail; cancelling returns the items to stock.</p>
                <div class="status-actions">
                    @foreach($nextStatuses as $next)
                        <form method="POST" action="{{ route('staff.orders.status', $order) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $next }}">
                            <button type="submit" class="button {{ $next === 'cancelled' ? 'button-danger' : 'button-primary' }}">
                                @switch($next)
                                    @case('paid') Mark as paid @break
                                    @case('shipped') Mark as shipped @break
                                    @case('delivered') Mark as delivered @break
                                    @case('cancelled') Cancel order @break
                                    @default Set to {{ $statusLabels[$next] ?? $next }}
                                @endswitch
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif

            <dl class="meta-list">
                <div><dt>Placed</dt><dd>{{ $order->placed_at->format('j F Y, g:ia') }}</dd></div>
                @if($order->paid_at)<div><dt>Paid</dt><dd>{{ $order->paid_at->format('j F Y, g:ia') }}</dd></div>@endif
                @if($order->shipped_at)<div><dt>Shipped</dt><dd>{{ $order->shipped_at->format('j F Y, g:ia') }}</dd></div>@endif
                @if($order->delivered_at)<div><dt>Delivered</dt><dd>{{ $order->delivered_at->format('j F Y, g:ia') }}</dd></div>@endif
                @if($order->cancelled_at)<div><dt>Cancelled</dt><dd>{{ $order->cancelled_at->format('j F Y, g:ia') }}</dd></div>@endif
                <div><dt>Account</dt><dd>{{ $order->user?->name ?? 'Guest checkout' }}@if($order->user) <span class="muted">({{ $order->user->email }})</span>@endif</dd></div>
            </dl>
        </section>

        <section class="panel">
            <h2>Mails for this order</h2>
            @if($order->mails->isEmpty())
                <p class="muted">No mails have been sent for this order yet.</p>
            @else
                <ul class="mail-list">
                    @foreach($order->mails->sortByDesc('sent_at') as $mail)
                        <li>
                            <details>
                                <summary>
                                    <span class="status-badge status-neutral">{{ $mail->typeLabel() }}</span>
                                    <span>{{ $mail->subject }}</span>
                                    <time class="muted small">{{ $mail->sent_at->format('j M Y, g:ia') }}</time>
                                </summary>
                                <pre class="mail-body">{{ $mail->body }}</pre>
                            </details>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
