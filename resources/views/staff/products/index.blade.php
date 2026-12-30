@extends('layouts.staff')

@section('title', 'Products — Staff — Alder & Ember')

@section('content')
<div class="container staff-page">
    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Products</h1>
        </div>
        <p class="muted">Edit stock, prices and availability. Past orders keep the prices they were made with.</p>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('staff.products.index') }}">
        <label class="sr-only" for="products-q">Search products</label>
        <input id="products-q" type="search" name="q" value="{{ $term }}" placeholder="Product name or SKU">
        <label class="sr-only" for="products-category">Category</label>
        <select id="products-category" name="category">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <label class="checkbox-line">
            <input type="checkbox" name="low" value="1" @checked($lowOnly)>
            <span>Low stock only (&le; {{ $threshold }})</span>
        </label>
        <button type="submit" class="button button-primary button-small">Filter</button>
        @if($term !== '' || $categoryId > 0 || $lowOnly)
            <a class="text-link" href="{{ route('staff.products.index') }}">Clear</a>
        @endif
    </form>

    <div class="panel panel-flush">
        @if($products->isEmpty())
            <p class="empty-inline">No products match these filters.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Category</th>
                            <th scope="col">SKUs</th>
                            <th scope="col" class="align-right">Price</th>
                            <th scope="col" class="align-right">Stock</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Edit</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $product)
                            @php
                                $totalStock = (int) $product->variants->sum('stock');
                                $minPrice = (int) $product->variants->min('price_cents');
                                $hasLow = $product->variants->contains(fn ($variant) => $variant->stock <= $threshold);
                            @endphp
                            <tr>
                                <td>
                                    <div class="cart-item">
                                        <img src="{{ $product->imageUrl() }}" alt="" width="56" height="42" loading="lazy">
                                        <div>
                                            <strong>{{ $product->name }}</strong>
                                            @if($product->featured)<span class="pill pill-featured pill-small">Featured</span>@endif
                                            <p class="muted small">{{ $product->variants->count() }} {{ \Illuminate\Support\Str::plural('option', $product->variants->count()) }} · {{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $product->category?->name }}</td>
                                <td>
                                    @foreach($product->variants as $variant)
                                        <code class="sku-line">{{ $variant->sku }}</code>
                                    @endforeach
                                </td>
                                <td class="align-right">{{ money($minPrice) }}</td>
                                <td class="align-right">
                                    <strong class="{{ $totalStock === 0 ? 'text-danger' : ($hasLow ? 'text-warning' : '') }}">{{ $totalStock }}</strong>
                                </td>
                                <td>
                                    @if($product->is_active)
                                        <span class="status-badge status-delivered">Active</span>
                                    @else
                                        <span class="status-badge status-cancelled">Hidden</span>
                                    @endif
                                </td>
                                <td class="align-right"><a class="text-link" href="{{ route('staff.products.edit', $product) }}">Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="pagination-wrap">{{ $products->links() }}</div>
</div>
@endsection
