<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public const SORTS = [
        'featured' => 'Featured',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
        'newest' => 'Newest',
    ];

    public const PRICE_BUCKETS = [
        'under-10' => ['Under £10', 0, 999],
        '10-20' => ['£10 to £20', 1000, 1999],
        '20-40' => ['£20 to £40', 2000, 3999],
        '40-plus' => ['£40 and over', 4000, null],
    ];

    /**
     * All products in the shop.
     */
    public function index(Request $request): View
    {
        return $this->listing($request, null);
    }

    /**
     * One category with filters and sorting.
     */
    public function show(Request $request, Category $category): View
    {
        return $this->listing($request, $category);
    }

    private function listing(Request $request, ?Category $category): View
    {
        $category ??= null;

        $typeQuery = Product::query()
            ->where('is_active', true)
            ->whereNotNull('type')
            ->where('type', '!=', '');

        if ($category) {
            $typeQuery->where('category_id', $category->id);
        }

        $types = (clone $typeQuery)->distinct()->orderBy('type')->pluck('type')->all();

        $type = (string) $request->query('type', '');
        if (! in_array($type, $types, true)) {
            $type = '';
        }

        $price = (string) $request->query('price', '');
        if (! array_key_exists($price, self::PRICE_BUCKETS)) {
            $price = '';
        }

        $sort = (string) $request->query('sort', 'featured');
        if (! array_key_exists($sort, self::SORTS)) {
            $sort = 'featured';
        }

        $inStock = $request->boolean('in_stock');

        $query = Product::query()
            ->with(['category', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true);

        if ($category) {
            $query->where('category_id', $category->id);
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($price !== '') {
            [, $min, $max] = self::PRICE_BUCKETS[$price];
            $query->where('price_cents', '>=', $min);
            if ($max !== null) {
                $query->where('price_cents', '<=', $max);
            }
        }

        if ($inStock) {
            $query->whereHas('variants', fn (Builder $q) => $q->where('stock', '>', 0));
        }

        match ($sort) {
            'price-asc' => $query->orderBy('price_cents')->orderBy('name'),
            'price-desc' => $query->orderByDesc('price_cents')->orderBy('name'),
            'name' => $query->orderBy('name'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('featured')->orderBy('name'),
        };

        $products = $query->paginate(12)->withQueryString();

        $categories = Category::orderBy('sort_order')->orderBy('name')->get();

        return view('products.index', [
            'category' => $category,
            'categories' => $categories,
            'products' => $products,
            'types' => $types,
            'sorts' => self::SORTS,
            'priceBuckets' => self::PRICE_BUCKETS,
            'filters' => [
                'type' => $type,
                'price' => $price,
                'sort' => $sort,
                'in_stock' => $inStock,
            ],
        ]);
    }
}
