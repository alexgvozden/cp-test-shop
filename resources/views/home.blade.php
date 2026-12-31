@extends('layouts.app')

@section('title', 'Alder & Ember — Coffee, tea and brewing gear')

@section('content')
@php
    $coffee = $categories->firstWhere('slug', 'coffee');
    $tea = $categories->firstWhere('slug', 'tea');
@endphp

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="eyebrow">Roasted and packed in Bristol</p>
            <h1>Coffee and tea worth slowing down for.</h1>
            <p class="hero-lead">Small-batch coffee, whole-leaf tea and the brewing gear that gets the best out of both. Chosen carefully, packed by hand, and on your doorstep in a couple of days.</p>
            <div class="hero-actions">
                <a class="button button-primary" href="{{ $coffee ? route('category.show', $coffee) : route('shop.index') }}">Shop coffee</a>
                <a class="button button-secondary" href="{{ $tea ? route('category.show', $tea) : route('shop.index') }}">Shop tea</a>
            </div>
            <ul class="hero-points">
                <li>Free UK delivery over £40</li>
                <li>Pay on invoice</li>
                <li>Roasted every Monday</li>
            </ul>
        </div>
        <div class="hero-art">
            <img src="{{ asset('images/hero.svg') }}" alt="A steaming kettle, a cup of coffee and a bag of coffee beans on a warm table" width="560" height="460">
        </div>
    </div>
</section>

<section class="container value-row" aria-label="Why shop with us">
    <div class="value-item">
        <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M12 3c3.5 4 6 6.8 6 10.2A6 6 0 0 1 6 13.2C6 9.8 8.5 7 12 3z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9.5 13.5c0 1.5 1.1 2.7 2.6 2.9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <div>
            <strong>Roasted in small batches</strong>
            <span>Every Monday morning, dated on the bag.</span>
        </div>
    </div>
    <div class="value-item">
        <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="7" cy="18" r="2" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17" cy="18" r="2" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
        <div>
            <strong>Free delivery over £40</strong>
            <span>Standard UK delivery in 3–5 working days.</span>
        </div>
    </div>
    <div class="value-item">
        <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 9h8M8 13h8M8 17h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <div>
            <strong>Pay on invoice</strong>
            <span>Order now, settle by bank transfer when it arrives.</span>
        </div>
    </div>
</section>

<section class="container section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Browse the shelves</p>
            <h2>Shop by category</h2>
        </div>
        <a class="text-link" href="{{ route('shop.index') }}">See all products &rarr;</a>
    </div>
    <div class="category-grid">
        @foreach($categories as $category)
            <a class="category-card" href="{{ route('category.show', $category) }}">
                <span class="category-card-media">
                    <img src="{{ asset('images/categories/'.$category->image) }}" alt="" width="320" height="240" loading="lazy">
                </span>
                <span class="category-card-body">
                    <strong>{{ $category->name }}</strong>
                    <span>{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('item', $category->products_count) }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>

@if($bestSellers['products']->isNotEmpty())
<section class="container section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Spring favourites</p>
            <h2>This season's best sellers</h2>
        </div>
        <a class="text-link" href="{{ route('shop.index', ['sort' => 'featured']) }}">Shop all favourites &rarr;</a>
    </div>
    <div class="best-seller-intro">
        <img src="{{ asset('images/best-sellers.svg') }}" alt="Coffee bags and tea tins lined up on a wooden shelf" width="160" height="116" loading="lazy">
        <p>
            @php
                $topSeller = $bestSellers['products']->first();
                $topSellerUnits = $bestSellers['units'][$topSeller->id] ?? 0;
            @endphp
            <strong>Top seller this season:</strong> {{ $topSeller->name }} &mdash; {{ $topSellerUnits }} sold in the last 90 days.
            The four lines below are the ones our customers have been reaching for most.
        </p>
    </div>
    <div class="product-grid">
        @foreach($bestSellers['products'] as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endif

@if($featured->isNotEmpty())
<section class="section section-tint">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Customer favourites</p>
                <h2>Loved in the shop this month</h2>
            </div>
            <a class="text-link" href="{{ route('shop.index', ['sort' => 'featured']) }}">Shop all favourites &rarr;</a>
        </div>
        <div class="product-grid">
            @foreach($featured as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="container section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Just in</p>
            <h2>New on the shelf</h2>
        </div>
        <a class="text-link" href="{{ route('shop.index', ['sort' => 'newest']) }}">See what's new &rarr;</a>
    </div>
    <div class="product-grid">
        @foreach($newest as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>

<section class="container section">
    <div class="story-band">
        <div class="story-copy">
            <p class="eyebrow">Our shop</p>
            <h2>A small shop on Market Lane, open six days a week.</h2>
            <p>We started Alder &amp; Ember in 2017 with one drum roaster and a stubborn belief that good coffee should not be a luxury. Today we roast for the shop and for our neighbours, and we taste every tea before it goes on the shelf.</p>
            <p>Pop in for a flat white, a chat about grinders, or to pick up an order. Everything you see online is on the shelves here too.</p>
            <a class="button button-secondary" href="{{ route('search') }}">Looking for something?</a>
        </div>
        <figure class="story-art">
            <img src="{{ asset('images/shop-front.svg') }}" alt="The Alder & Ember shop front with a striped awning and a coffee cup in the window" width="520" height="360" loading="lazy">
        </figure>
    </div>
</section>
@endsection
