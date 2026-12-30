@extends('layouts.app')

@section('title', $term !== '' ? 'Search: '.$term.' — Alder & Ember' : 'Search — Alder & Ember')

@section('content')
<div class="container page-head">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span>Search</span>
    </nav>
    <h1>Search the shop</h1>
    <form class="search-page-form" action="{{ route('search') }}" method="GET" role="search">
        <label class="sr-only" for="search-page-input">Search products</label>
        <input id="search-page-input" type="search" name="q" value="{{ $term }}" placeholder="Try “Ethiopia”, “teapot” or “grinder”">
        <button type="submit" class="button button-primary">Search</button>
    </form>
</div>

<div class="container section section-tight">
    @if($term === '' || ! $products)
        <p class="page-lead">Type a name, a type of tea, or a piece of kit to find it. Here are a few favourites to start you off.</p>
        <div class="product-grid">
            @foreach($suggestions as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    @else
        <div class="listing-meta">
            <p>
                @if($products->total() > 0)
                    {{ $products->total() }} {{ \Illuminate\Support\Str::plural('result', $products->total()) }} for <strong>“{{ $term }}”</strong>
                @else
                    No results for <strong>“{{ $term }}”</strong>
                @endif
            </p>
            @if($products->total() > 0)
                <form class="sort-inline" method="GET" action="{{ route('search') }}">
                    <input type="hidden" name="q" value="{{ $term }}">
                    <label for="search-sort">Sort</label>
                    <select id="search-sort" name="sort" onchange="this.form.submit()">
                        @foreach($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="button button-secondary button-small">Sort</button></noscript>
                </form>
            @endif
        </div>

        @if($products->total() === 0)
            <div class="empty-state">
                <h2>We couldn't find that</h2>
                <p>Check the spelling, or try a broader word like “coffee”, “tea” or “mug”.</p>
                <a class="button button-secondary" href="{{ route('shop.index') }}">Browse everything</a>
            </div>
        @else
            <div class="product-grid">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @endif
    @endif
</div>
@endsection
