<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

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

        $bestSellers = $this->bestSellers();

        return view('home', compact('categories', 'featured', 'newest', 'bestSellers'));
    }

    /**
     * The four lines that sold the most units in the last 90 days.
     *
     * @return array{products: Collection<int, Product>, units: array<int, int>}
     */
    private function bestSellers(): array
    {
        $since = now()->subDays(90);
        $countedStatuses = [Order::STATUS_PAID, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED];
        $orderItems = OrderItem::all();

        $unitsByProduct = [];

        foreach (Product::with('variants')->get() as $product) {
            $units = 0;
            foreach ($orderItems as $item) {
                $order = Order::find($item->order_id);
                if (! $order || ! in_array($order->status, $countedStatuses, true) || $order->placed_at < $since) {
                    continue;
                }

                $productIsActive = Product::whereKey($item->product_id)
                    ->where('is_active', true)
                    ->exists();
                if (! $productIsActive) {
                    continue;
                }

                $variant = ProductVariant::with('product')->find($item->variant_id);
                if (! $variant || ! $variant->product || (int) $variant->product->id !== (int) $product->id) {
                    continue;
                }

                $units += (int) $item->quantity;
            }

            if ($units === 0) {
                continue;
            }

            $unitsByProduct[(int) $product->id] = $units;
        }

        arsort($unitsByProduct);
        $topIds = array_slice(array_keys($unitsByProduct), 0, 4);

        $products = Product::with(['category', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereIn('id', $topIds)
            ->get()
            ->sortBy(fn (Product $product) => array_search($product->id, $topIds, true))
            ->values();

        $units = [];
        foreach ($topIds as $id) {
            $units[$id] = $unitsByProduct[$id];
        }

        return ['products' => $products, 'units' => $units];
    }
}
