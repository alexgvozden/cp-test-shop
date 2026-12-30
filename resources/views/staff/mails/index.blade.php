@extends('layouts.staff')

@section('title', 'Sent mails — Staff — Alder & Ember')

@section('content')
<div class="container staff-page">
    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Sent mails</h1>
        </div>
        <p class="muted">Every mail the shop has sent, written here by the worker and kept for reference. No real email is sent.</p>
    </div>

    <div class="chip-row">
        <a class="chip {{ $type === '' ? 'is-active' : '' }}" href="{{ route('staff.mails.index') }}">All</a>
        @foreach($typeLabels as $key => $label)
            <a class="chip {{ $type === $key ? 'is-active' : '' }}" href="{{ route('staff.mails.index', ['type' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="panel panel-flush">
        @if($mails->isEmpty())
            <p class="empty-inline">No mails have been sent yet. Order confirmations, shipping notices and the nightly stock warning appear here.</p>
        @else
            <ul class="mail-list">
                @foreach($mails as $mail)
                    <li>
                        <details>
                            <summary>
                                <span class="status-badge status-neutral">{{ $mail->typeLabel() }}</span>
                                <span class="mail-subject">{{ $mail->subject }}</span>
                                <span class="mail-to muted small">To {{ $mail->to_name ? $mail->to_name.' <'.$mail->to_email.'>' : $mail->to_email }}</span>
                                <time class="muted small">{{ $mail->sent_at->format('j M Y, g:ia') }}</time>
                            </summary>
                            <div class="mail-detail">
                                @if($mail->order)
                                    <p class="muted small">Order: <a class="text-link" href="{{ route('staff.orders.show', $mail->order) }}">{{ $mail->order->order_number }}</a></p>
                                @endif
                                <pre class="mail-body">{{ $mail->body }}</pre>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="pagination-wrap">{{ $mails->links() }}</div>
</div>
@endsection
