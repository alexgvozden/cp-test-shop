<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $term = mb_substr($term, 0, 100);
        $categoryId = (int) $request->query('category', 0);
        $lowOnly = $request->boolean('low');

        $query = Product::query()
            ->with(['category', 'variants'])
            ->withCount('reviews');

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $like));
            });
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($lowOnly) {
            $threshold = (int) config('shop.low_stock_threshold', 5);
            $query->whereHas('variants', fn ($v) => $v->where('stock', '<=', $threshold));
        }

        $products = $query
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('sort_order')->orderBy('name')->get();
        $threshold = (int) config('shop.low_stock_threshold', 5);

        return view('staff.products.index', compact('products', 'categories', 'term', 'categoryId', 'lowOnly', 'threshold'));
    }

    public function edit(Product $product): View
    {
        $product->load(['variants', 'category']);
        $categories = Category::orderBy('sort_order')->orderBy('name')->get();

        return view('staff.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'is_active' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'variants' => ['required', 'array'],
            'variants.*.label' => ['required', 'string', 'max:80'],
            'variants.*.sku' => ['required', 'string', 'max:40'],
            'variants.*.price' => ['required', 'string', 'max:12', 'regex:/^\d+(\.\d{1,2})?$/'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [
            'variants.*.price.regex' => 'Enter the price in pounds, for example 8.50.',
        ]);

        $product->load('variants');
        $variantIds = $product->variants->pluck('id')->map(fn ($id) => (int) $id)->all();

        $errors = [];
        $updates = [];

        foreach ($data['variants'] as $id => $row) {
            $id = (int) $id;
            if (! in_array($id, $variantIds, true)) {
                continue;
            }

            $priceCents = pounds_to_cents($row['price']);
            if ($priceCents === null) {
                $errors["variants.$id.price"] = 'Enter the price in pounds, for example 8.50.';
                continue;
            }

            $skuTaken = ProductVariant::where('sku', $row['sku'])
                ->where('id', '!=', $id)
                ->exists();
            if ($skuTaken) {
                $errors["variants.$id.sku"] = 'That SKU is already used by another product.';
                continue;
            }

            $updates[$id] = [
                'label' => $row['label'],
                'sku' => $row['sku'],
                'price_cents' => $priceCents,
                'stock' => (int) $row['stock'],
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($product, $data, $updates): void {
            $product->fill([
                'name' => $data['name'],
                'short_description' => $data['short_description'],
                'description' => $data['description'],
                'category_id' => (int) $data['category_id'],
                'is_active' => (bool) ($data['is_active'] ?? false),
                'featured' => (bool) ($data['featured'] ?? false),
            ]);

            foreach ($product->variants as $variant) {
                if (isset($updates[$variant->id])) {
                    $variant->update($updates[$variant->id]);
                }
            }

            $product->price_cents = (int) $product->variants()->min('price_cents');
            $product->save();
        });

        return redirect()
            ->route('staff.products.edit', $product)
            ->with('success', 'Product saved. Orders already placed keep the prices they were made with.');
    }
}
