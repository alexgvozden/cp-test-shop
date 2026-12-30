<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function thankYou(Request $request, Order $order): View|RedirectResponse
    {
        $isRecent = (int) $request->session()->get('last_order_id') === $order->id;
        $user = $request->user();
        $canView = $isRecent
            || ($user && ($user->is_staff || $order->user_id === $user->id));

        if (! $canView) {
            abort(404);
        }

        $order->load('items');

        return view('orders.show', ['order' => $order, 'justPlaced' => $isRecent]);
    }

    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('account.orders', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        $user = $request->user();

        if (! $user->is_staff && $order->user_id !== $user->id) {
            abort(404);
        }

        $order->load('items');

        return view('orders.show', ['order' => $order, 'justPlaced' => false]);
    }
}
