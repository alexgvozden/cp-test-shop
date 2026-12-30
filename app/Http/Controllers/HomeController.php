<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount([
            'products' => fn ($query) => $query->where('is_active', true),
        ])->orderBy('sort_order')->orderBy('name')->get();

        $cardQuery = Product::with(['category', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true);

        $featured = (clone $cardQuery)
            ->where('featured', true)
            ->orderBy('name')
            ->limit(8)
            ->get();

        $newest = (clone $cardQuery)
            ->latest()
            ->limit(4)
            ->get();

        return view('home', compact('categories', 'featured', 'newest'));
    }
}
