<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(Request $request, Product $product): View
    {
        abort_unless($product->is_active || $request->user()?->is_staff, 404);

        $product->load([
            'category',
            'variants',
            'reviews' => fn ($query) => $query->latest(),
        ]);

        $related = Product::with(['category', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true)
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->limit(4)
            ->get();

        $averageRating = $product->reviews->isEmpty()
            ? null
            : round((float) $product->reviews->avg('rating'), 1);

        $totalStock = (int) $product->variants->sum('stock');

        $userReview = $request->user()
            ? $product->reviews->firstWhere('user_id', $request->user()->id)
            : null;

        return view('products.show', [
            'product' => $product,
            'related' => $related,
            'averageRating' => $averageRating,
            'totalStock' => $totalStock,
            'userReview' => $userReview,
        ]);
    }

    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:140'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $existing = Review::where('product_id', $product->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($existing) {
            return back()->with('error', 'You have already reviewed this product.');
        }

        $product->reviews()->create([
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
            'rating' => (int) $data['rating'],
            'title' => $data['title'],
            'body' => $data['body'],
        ]);

        return redirect()
            ->route('product.show', $product)
            ->with('success', 'Thank you, your review has been posted.')
            ->withFragment('reviews');
    }
}
