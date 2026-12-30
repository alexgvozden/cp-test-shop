@extends('layouts.app')

@section('title', $product->name.' — Alder & Ember')
@section('description', $product->short_description)

@section('content')
@php
    $firstAvailable = $product->variants->firstWhere('stock', '>', 0) ?? $product->variants->first();
    $selectedId = (int) old('variant_id', $firstAvailable?->id);
    $selectedVariant = $product->variants->firstWhere('id', $selectedId) ?? $firstAvailable;
    $selectedStock = (int) ($selectedVariant->stock ?? 0);
    $reviewCount = $product->reviews->count();
@endphp

<div class="container page-head page-head-tight">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a>
        <span aria-hidden="true">/</span>
        <span>{{ $product->name }}</span>
    </nav>
</div>

<div class="container product-layout">
    <div class="product-media">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="600" height="450">
        @if($product->featured)
            <span class="pill pill-featured">Shop favourite</span>
        @endif
    </div>

    <div class="product-info">
        <p class="product-cat"><a href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a>@if($product->type) <span>· {{ $product->type }}</span>@endif</p>
        <h1>{{ $product->name }}</h1>

        @if($reviewCount > 0)
            <a class="product-rating" href="#reviews">
                @include('partials.stars', ['rating' => $averageRating])
                <span>{{ number_format((float) $averageRating, 1) }} · {{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
            </a>
        @endif

        <p class="product-price" id="product-price">{{ money($selectedVariant->price_cents ?? $product->price_cents) }}</p>
        <p class="product-lead">{{ $product->short_description }}</p>

        @if($totalStock > 0)
            <form method="POST" action="{{ route('cart.add') }}" class="product-form">
                @csrf
                <div class="form-group">
                    <span class="form-label" id="variant-label">{{ $product->option_name }}</span>
                    <div class="variant-list" role="radiogroup" aria-labelledby="variant-label">
                        @foreach($product->variants as $variant)
                            <label class="variant-option {{ $variant->stock === 0 ? 'is-disabled' : '' }}">
                                <input type="radio" name="variant_id" value="{{ $variant->id }}"
                                    data-price="{{ $variant->price_cents }}"
                                    data-stock="{{ $variant->stock }}"
                                    @checked($selectedVariant && $selectedVariant->id === $variant->id)
                                    @disabled($variant->stock === 0)>
                                <span class="variant-main">
                                    <span class="variant-label">{{ $variant->label }}</span>
                                    <span class="variant-price">{{ money($variant->price_cents) }}</span>
                                </span>
                                <span class="variant-stock">
                                    @if($variant->stock === 0)
                                        Sold out
                                    @elseif($variant->stock <= 5)
                                        Only {{ $variant->stock }} left
                                    @else
                                        In stock
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                @if($product->hasGrindChoice())
                    <div class="form-group">
                        <label class="form-label" for="grind">Grind</label>
                        <select id="grind" name="grind" required>
                            <option value="">Choose a grind…</option>
                            @foreach($product->grindChoices() as $choice)
                                <option value="{{ $choice }}" @selected(old('grind') === $choice)>{{ $choice }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="brew-tip" id="brew-tip" aria-live="polite">
                        <div class="brew-tip-head">
                            <strong>Brew tip</strong>
                            <span id="brew-tip-for">Pick a grind</span>
                        </div>
                        <p id="brew-tip-text">Choose a grind above and we will suggest how to brew it.</p>
                    </div>
                @endif

                <div class="form-row form-row-end">
                    <div class="form-group qty-group">
                        <label class="form-label" for="qty">Quantity</label>
                        <input id="qty" type="number" name="qty" min="1" max="{{ max(1, $selectedStock) }}" value="{{ old('qty', 1) }}" inputmode="numeric">
                    </div>
                    <button type="submit" class="button button-primary button-wide">Add to basket</button>
                </div>

                <p class="stock-note" id="product-stock-note" aria-live="polite">
                    @if($selectedStock === 0)
                        Sold out
                    @elseif($selectedStock <= 5)
                        Only {{ $selectedStock }} left in stock
                    @else
                        In stock — ready to send
                    @endif
                </p>
                <p class="muted small">SKU {{ $selectedVariant->sku ?? '' }} · Free standard UK delivery over £40 · Pay on invoice</p>
            </form>
        @else
            <div class="sold-out-box">
                <strong>Sold out for now</strong>
                <p>This one has sold out. We restock every week, so do check back soon.</p>
            </div>
        @endif

        <div class="product-description">
            {!! nl2br(e($product->description)) !!}
        </div>
    </div>
</div>

<section class="container section" id="reviews">
    <div class="section-head">
        <div>
            <p class="eyebrow">From the people who brew it</p>
            <h2>Reviews @if($reviewCount > 0)<span class="muted">({{ $reviewCount }})</span>@endif</h2>
        </div>
        @if($reviewCount > 0)
            <div class="review-summary">
                @include('partials.stars', ['rating' => $averageRating])
                <span>{{ number_format((float) $averageRating, 1) }} out of 5</span>
            </div>
        @endif
    </div>

    <div class="reviews-layout">
        <div class="reviews-list">
            @forelse($product->reviews as $review)
                <article class="review">
                    <div class="review-head">
                        <div>
                            <strong>{{ $review->title }}</strong>
                            <p class="review-meta">{{ $review->author_name }} · {{ $review->created_at->format('j M Y') }}</p>
                        </div>
                        @include('partials.stars', ['rating' => $review->rating])
                    </div>
                    <p>{{ $review->body }}</p>
                </article>
            @empty
                <p class="muted">No reviews yet. Be the first to leave one.</p>
            @endforelse
        </div>

        <aside class="review-form-card">
            @auth
                @if($userReview)
                    <h3>Thanks for your review</h3>
                    <p class="muted">You have already reviewed {{ $product->name }}. You gave it {{ $userReview->rating }} out of 5.</p>
                @else
                    <h3>Write a review</h3>
                    <form method="POST" action="{{ route('product.reviews.store', $product) }}" class="stack-form">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="review-rating">Rating</label>
                            <select id="review-rating" name="rating" required>
                                @foreach([5 => '5 — Excellent', 4 => '4 — Very good', 3 => '3 — Good', 2 => '2 — Fair', 1 => '1 — Poor'] as $value => $label)
                                    <option value="{{ $value }}" @selected((int) old('rating', 5) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="review-title">Headline</label>
                            <input id="review-title" type="text" name="title" value="{{ old('title') }}" maxlength="140" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="review-body">Your review</label>
                            <textarea id="review-body" name="body" rows="4" maxlength="2000" required>{{ old('body') }}</textarea>
                        </div>
                        <button type="submit" class="button button-primary">Post review</button>
                    </form>
                @endif
            @else
                <h3>Bought this?</h3>
                <p class="muted">Sign in to leave a review and help the next person choose.</p>
                <a class="button button-secondary" href="{{ route('login') }}">Sign in to review</a>
            @endauth
        </aside>
    </div>
</section>

@if($related->isNotEmpty())
<section class="section section-tint">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">You might also like</p>
                <h2>More from {{ $product->category->name }}</h2>
            </div>
            <a class="text-link" href="{{ route('category.show', $product->category) }}">View category &rarr;</a>
        </div>
        <div class="product-grid">
            @foreach($related as $relatedProduct)
                @include('partials.product-card', ['product' => $relatedProduct])
            @endforeach
        </div>
    </div>
</section>
@endif

@push('head')
<script>
(function () {
    var price = document.getElementById('product-price');
    var stockNote = document.getElementById('product-stock-note');
    var qty = document.getElementById('qty');
    var radios = document.querySelectorAll('input[name="variant_id"]');

    function pounds(cents) {
        return '£' + (cents / 100).toFixed(2);
    }

    function update() {
        var checked = document.querySelector('input[name="variant_id"]:checked');
        if (!checked) {
            return;
        }
        var stock = Number(checked.dataset.stock);
        if (price) {
            price.textContent = pounds(Number(checked.dataset.price));
        }
        if (qty) {
            qty.max = String(Math.max(1, stock));
            if (Number(qty.value) > stock) {
                qty.value = String(Math.max(1, stock));
            }
        }
        if (stockNote) {
            stockNote.textContent = stock === 0
                ? 'Sold out'
                : (stock <= 5 ? 'Only ' + stock + ' left in stock' : 'In stock — ready to send');
        }
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', update);
    });
    if (qty) {
        qty.addEventListener('change', function () {
            var max = Number(qty.max);
            if (Number(qty.value) > max) { qty.value = String(max); }
            if (Number(qty.value) < 1) { qty.value = '1'; }
        });
    }
})();
</script>
@endpush

@push('scripts')
<script>
(function () {
    var grindSelect = document.getElementById('grind');
    var tipFor = document.getElementById('brew-tip-for');
    var tipText = document.getElementById('brew-tip-text');
    var brewTips = {
        'Whole bean': { text: 'Grind fresh just before brewing: the aromatics start to fade as soon as the bean is broken.' },
        'Filter': { text: 'A medium grind, about the size of table salt, gives a clean cup in a dripper or filter machine.' },
        'Cafetière': { text: 'Use a coarse grind like sea salt and steep for four minutes before pressing slowly.' }
    };

    if (!grindSelect) {
        return;
    }

    grindSelect.addEventListener('change', function () {
        var choice = grindSelect.value;
        if (choice === '') {
            tipFor.textContent = 'Pick a grind';
            tipText.textContent = 'Choose a grind above and we will suggest how to brew it.';
            return;
        }
        tipFor.textContent = choice;
        tipText.textContent = brewTips[choice].text;
    });
})();
</script>
@endpush
@endsection
