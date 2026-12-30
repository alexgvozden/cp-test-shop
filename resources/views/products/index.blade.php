@extends('layouts.app')

@section('title', ($category ? $category->name : 'All products').' — Alder & Ember')
@section('description', $category ? \Illuminate\Support\Str::limit(strip_tags($category->description), 150) : 'Every coffee, tea and piece of brewing kit we stock at Alder & Ember.')

@section('content')
<div class="container page-head">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('shop.index') }}">Shop</a>
        @if($category)
            <span aria-hidden="true">/</span>
            <span>{{ $category->name }}</span>
        @endif
    </nav>

    @if($category)
        <h1>{{ $category->name }}</h1>
        <p class="page-lead">{{ $category->description }}</p>
    @else
        <h1>Everything in the shop</h1>
        <p class="page-lead">Coffee, tea, brewing gear and the bits and pieces that make a better cup.</p>
    @endif
</div>

<div class="container category-layout">
    <aside class="filter-panel" aria-label="Filter products">
        <form method="GET" action="{{ $category ? route('category.show', $category) : route('shop.index') }}" class="filter-form">
            <div class="filter-group">
                <label for="filter-type">Type</label>
                <select id="filter-type" name="type">
                    <option value="">All types</option>
                    @foreach($types as $typeOption)
                        <option value="{{ $typeOption }}" @selected($filters['type'] === $typeOption)>{{ $typeOption }}</option>
                    @endforeach
                </select>
            </div>

            <fieldset class="filter-group">
                <legend>Price</legend>
                <label class="radio-line">
                    <input type="radio" name="price" value="" @checked($filters['price'] === '')>
                    <span>Any price</span>
                </label>
                @foreach($priceBuckets as $key => [$label])
                    <label class="radio-line">
                        <input type="radio" name="price" value="{{ $key }}" @checked($filters['price'] === $key)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </fieldset>

            <div class="filter-group">
                <label class="checkbox-line">
                    <input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'])>
                    <span>In stock only</span>
                </label>
            </div>

            <div class="filter-group">
                <label for="filter-sort">Sort by</label>
                <select id="filter-sort" name="sort">
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="button button-primary button-small">Apply</button>
                @if($filters['type'] !== '' || $filters['price'] !== '' || $filters['in_stock'] || $filters['sort'] !== 'featured')
                    <a class="text-link" href="{{ $category ? route('category.show', $category) : route('shop.index') }}">Clear</a>
                @endif
            </div>
        </form>
    </aside>

    <div class="listing-results">
        <div class="listing-meta">
            <p>{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
            @if($category)
                <div class="chip-row">
                    @foreach($categories as $other)
                        <a class="chip {{ $other->is($category) ? 'is-active' : '' }}" href="{{ route('category.show', $other) }}">{{ $other->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        @if($products->isEmpty())
            <div class="empty-state">
                <h2>Nothing matches those filters</h2>
                <p>Try widening the price or clearing the filters to see everything in this category.</p>
                <a class="button button-secondary" href="{{ $category ? route('category.show', $category) : route('shop.index') }}">Clear filters</a>
            </div>
        @else
            <div class="product-grid">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>

            <div class="pagination-wrap">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
