<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    private const SORTS = [
        'relevance' => 'Most relevant',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ];

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $term = mb_substr($term, 0, 100);

        $sort = (string) $request->query('sort', 'relevance');
        if (! array_key_exists($sort, self::SORTS)) {
            $sort = 'relevance';
        }

        $products = null;

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';

            $query = Product::query()
                ->with(['category', 'variants'])
                ->withAvg('reviews', 'rating')
                ->withCount('reviews')
                ->where('is_active', true)
                ->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('short_description', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('type', 'like', $like)
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));
                });

            match ($sort) {
                'price-asc' => $query->orderBy('price_cents')->orderBy('name'),
                'price-desc' => $query->orderByDesc('price_cents')->orderBy('name'),
                'name' => $query->orderBy('name'),
                default => $query->orderByDesc('featured')->orderBy('name'),
            };

            $products = $query->paginate(12)->withQueryString();
        }

        $suggestions = Product::query()
            ->with(['category', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true)
            ->where('featured', true)
            ->orderBy('name')
            ->limit(4)
            ->get();

        return view('search', [
            'term' => $term,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'products' => $products,
            'suggestions' => $suggestions,
        ]);
    }
}
