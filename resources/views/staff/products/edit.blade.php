@extends('layouts.staff')

@section('title', 'Edit '.$product->name.' — Staff — Alder & Ember')

@section('content')
<div class="container staff-page">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('staff.products.index') }}">Products</a>
        <span aria-hidden="true">/</span>
        <span>{{ $product->name }}</span>
    </nav>

    <div class="staff-page-head">
        <div>
            <p class="eyebrow">Shop admin</p>
            <h1>Edit product</h1>
        </div>
        <a class="text-link" href="{{ route('product.show', $product) }}" target="_blank" rel="noopener">View in shop &rarr;</a>
    </div>

    <form method="POST" action="{{ route('staff.products.update', $product) }}" class="staff-form">
        @csrf
        @method('PUT')

        <div class="staff-columns">
            <section class="panel">
                <h2>Details</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="name">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group form-grid-full">
                        <label class="form-label" for="short_description">Short description <span class="muted">(shown on product cards)</span></label>
                        <input id="short_description" type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" required maxlength="255">
                    </div>
                    <div class="form-group form-grid-full">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" rows="7" required maxlength="5000">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>

                <div class="checkbox-row">
                    <input type="hidden" name="is_active" value="0">
                    <label class="checkbox-line">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>
                        <span>Visible in the shop (active)</span>
                    </label>
                    <input type="hidden" name="featured" value="0">
                    <label class="checkbox-line">
                        <input type="checkbox" name="featured" value="1" @checked(old('featured', $product->featured))>
                        <span>Featured on the home page</span>
                    </label>
                </div>
            </section>

            <section class="panel panel-product-image">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="300" height="225">
                <dl class="meta-list">
                    <div><dt>Slug</dt><dd><code>{{ $product->slug }}</code></dd></div>
                    <div><dt>Type</dt><dd>{{ $product->type ?: '—' }}</dd></div>
                    <div><dt>Option</dt><dd>{{ $product->option_name }}</dd></div>
                    <div><dt>Grind</dt><dd>{{ $product->hasGrindChoice() ? implode(', ', $product->grindChoices()) : 'None' }}</dd></div>
                    <div><dt>From</dt><dd>{{ money((int) $product->variants->min('price_cents')) }}</dd></div>
                </dl>
            </section>
        </div>

        <section class="panel">
            <h2>Options, prices and stock</h2>
            <p class="muted">Prices are in pounds and include VAT. Stock is the number of units available to sell; a sold-out option has 0.</p>
            <div class="table-wrap">
                <table class="table variant-edit-table">
                    <thead>
                        <tr>
                            <th scope="col">Option label</th>
                            <th scope="col">SKU</th>
                            <th scope="col">Price (£)</th>
                            <th scope="col">Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($product->variants as $variant)
                            <tr>
                                <td>
                                    <label class="sr-only" for="variant-label-{{ $variant->id }}">Label for {{ $variant->sku }}</label>
                                    <input id="variant-label-{{ $variant->id }}" type="text" name="variants[{{ $variant->id }}][label]" value="{{ old('variants.'.$variant->id.'.label', $variant->label) }}" required maxlength="80">
                                </td>
                                <td>
                                    <label class="sr-only" for="variant-sku-{{ $variant->id }}">SKU for {{ $variant->label }}</label>
                                    <input id="variant-sku-{{ $variant->id }}" type="text" name="variants[{{ $variant->id }}][sku]" value="{{ old('variants.'.$variant->id.'.sku', $variant->sku) }}" required maxlength="40">
                                </td>
                                <td>
                                    <label class="sr-only" for="variant-price-{{ $variant->id }}">Price for {{ $variant->label }}</label>
                                    <input id="variant-price-{{ $variant->id }}" type="text" inputmode="decimal" name="variants[{{ $variant->id }}][price]" value="{{ old('variants.'.$variant->id.'.price', cents_to_pounds($variant->price_cents)) }}" required maxlength="12">
                                </td>
                                <td>
                                    <label class="sr-only" for="variant-stock-{{ $variant->id }}">Stock for {{ $variant->label }}</label>
                                    <input id="variant-stock-{{ $variant->id }}" type="number" inputmode="numeric" name="variants[{{ $variant->id }}][stock]" value="{{ old('variants.'.$variant->id.'.stock', $variant->stock) }}" required min="0" max="1000000">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="staff-form-actions">
            <button type="submit" class="button button-primary">Save product</button>
            <a class="text-link" href="{{ route('staff.products.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
