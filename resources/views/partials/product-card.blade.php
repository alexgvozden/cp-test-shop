@php
    $totalStock = (int) $product->variants->sum('stock');
    $minPrice = (int) $product->variants->min('price_cents');
    $variantCount = $product->variants->count();
@endphp
<article class="product-card">
    <a class="product-card-media" href="{{ route('product.show', $product) }}">
        <img src="{{ $product->imageUrl() }}" alt="" loading="lazy" width="400" height="300">
        @if($totalStock === 0)
            <span class="pill pill-soldout">Sold out</span>
        @elseif($totalStock <= 5)
            <span class="pill pill-low">Only {{ $totalStock }} left</span>
        @endif
    </a>
    <div class="product-card-body">
        <p class="product-card-cat">{{ $product->category?->name }}</p>
        <h3 class="product-card-title"><a href="{{ route('product.show', $product) }}">{{ $product->name }}</a></h3>
        <p class="product-card-desc">{{ $product->short_description }}</p>
        <div class="product-card-foot">
            <span class="price">@if($variantCount > 1)<small>from</small> @endif{{ money($minPrice) }}</span>
            @if(($product->reviews_count ?? 0) > 0)
                <span class="rating-inline">
                    @include('partials.stars', ['rating' => $product->reviews_avg_rating])
                    <span>{{ number_format((float) $product->reviews_avg_rating, 1) }} ({{ $product->reviews_count }})</span>
                </span>
            @endif
        </div>
    </div>
</article>
