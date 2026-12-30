@extends('layouts.staff')

@section('title', 'Discount codes — Staff — Alder & Ember')

@section('content')
<div class="container staff-page">
    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Discount codes</h1>
        </div>
    </div>

    <div class="staff-columns staff-columns-wide-left">
        <section class="panel">
            <h2>All codes</h2>
            @if($discounts->isEmpty())
                <p class="muted">No discount codes yet. Create one with the form opposite.</p>
            @else
                <div class="discount-cards">
                    @foreach($discounts as $discount)
                        <details class="discount-card">
                            <summary>
                                <span class="discount-code">{{ $discount->code }}</span>
                                <span class="discount-desc">{{ $discount->description() }}</span>
                                <span class="status-badge {{ $discount->statusLabel() === 'Active' ? 'status-delivered' : ($discount->statusLabel() === 'Expired' ? 'status-cancelled' : 'status-neutral') }}">{{ $discount->statusLabel() }}</span>
                                <span class="muted small">Expires {{ $discount->expires_at->format('j M Y') }} · used {{ $discount->used_count }} {{ \Illuminate\Support\Str::plural('time', $discount->used_count) }}@if($discount->max_uses !== null) · limit {{ $discount->max_uses }}@endif</span>
                            </summary>
                            <form method="POST" action="{{ route('staff.discounts.update', $discount) }}" class="stack-form discount-edit-form">
                                @csrf
                                @method('PUT')
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label" for="code-{{ $discount->id }}">Code</label>
                                        <input id="code-{{ $discount->id }}" type="text" name="code" value="{{ old('code', $discount->code) }}" required maxlength="40">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="type-{{ $discount->id }}">Type</label>
                                        <select id="type-{{ $discount->id }}" name="type">
                                            <option value="percent" @selected($discount->type === 'percent')>Percent off</option>
                                            <option value="fixed" @selected($discount->type === 'fixed')>Pounds off</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="value-{{ $discount->id }}">Value <span class="muted">(percent or £)</span></label>
                                        <input id="value-{{ $discount->id }}" type="text" name="value" value="{{ old('value', $discount->type === 'percent' ? $discount->value : cents_to_pounds($discount->value)) }}" required maxlength="12">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="min-order-{{ $discount->id }}">Smallest order (£)</label>
                                        <input id="min-order-{{ $discount->id }}" type="text" name="min_order" value="{{ old('min_order', cents_to_pounds($discount->min_order_cents)) }}" maxlength="12">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="max-uses-{{ $discount->id }}">Total uses allowed <span class="muted">(blank for no limit)</span></label>
                                        <input id="max-uses-{{ $discount->id }}" type="number" inputmode="numeric" name="max_uses" min="1" step="1" value="{{ old('max_uses', $discount->max_uses) }}">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="expires-{{ $discount->id }}">Ends on</label>
                                        <input id="expires-{{ $discount->id }}" type="date" name="expires_at" value="{{ old('expires_at', $discount->expires_at->format('Y-m-d')) }}" required>
                                    </div>
                                    <div class="form-group">
                                        <span class="form-label">Status</span>
                                        <input type="hidden" name="is_active" value="0">
                                        <label class="checkbox-line">
                                            <input type="checkbox" name="is_active" value="1" @checked($discount->is_active)>
                                            <span>Active</span>
                                        </label>
                                    </div>
                                </div>
                                <button type="submit" class="button button-primary button-small">Save changes</button>
                            </form>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="panel">
            <h2>Create a code</h2>
            <form method="POST" action="{{ route('staff.discounts.store') }}" class="stack-form">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="new-code">Code</label>
                    <input id="new-code" type="text" name="code" value="{{ old('code') }}" placeholder="e.g. SPRING10" required maxlength="40" autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-type">Type</label>
                    <select id="new-type" name="type">
                        <option value="percent" @selected(old('type', 'percent') === 'percent')>Percent off</option>
                        <option value="fixed" @selected(old('type') === 'fixed')>Pounds off</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-value">Value <span class="muted">(percent 1–100, or pounds e.g. 5.00)</span></label>
                    <input id="new-value" type="text" name="value" value="{{ old('value') }}" required maxlength="12">
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-min-order">Smallest order (£) <span class="muted">(0 for none)</span></label>
                    <input id="new-min-order" type="text" name="min_order" value="{{ old('min_order', '0') }}" maxlength="12">
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-max-uses">Total uses allowed <span class="muted">(blank for no limit)</span></label>
                    <input id="new-max-uses" type="number" inputmode="numeric" name="max_uses" min="1" step="1" value="{{ old('max_uses') }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-expires">Ends on</label>
                    <input id="new-expires" type="date" name="expires_at" value="{{ old('expires_at', now()->addMonth()->format('Y-m-d')) }}" required>
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-line">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1')>
                    <span>Active right away</span>
                </label>
                <button type="submit" class="button button-primary">Create code</button>
            </form>
        </section>
    </div>
</div>
@endsection
