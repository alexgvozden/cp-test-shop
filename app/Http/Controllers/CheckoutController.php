<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $lines = cart()->items();

        if ($lines === []) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        foreach ($lines as $line) {
            if (! $line['available']) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', $line['product']->name.' is sold out. Please remove it from your cart before checking out.');
            }
        }

        $user = $request->user();
        $lastOrder = $user?->orders()->latest('placed_at')->first();
        $deliveryMethod = (string) old('delivery_method', 'standard');
        if (! in_array($deliveryMethod, ['standard', 'express'], true)) {
            $deliveryMethod = 'standard';
        }

        $summary = cart()->summary($deliveryMethod);

        $defaults = [
            'email' => old('email', $user?->email ?? $lastOrder?->email ?? ''),
            'customer_name' => old('customer_name', $user?->name ?? $lastOrder?->customer_name ?? ''),
            'phone' => old('phone', $lastOrder?->phone ?? ''),
            'shipping_line1' => old('shipping_line1', $lastOrder?->shipping_line1 ?? ''),
            'shipping_line2' => old('shipping_line2', $lastOrder?->shipping_line2 ?? ''),
            'shipping_city' => old('shipping_city', $lastOrder?->shipping_city ?? ''),
            'shipping_postcode' => old('shipping_postcode', $lastOrder?->shipping_postcode ?? ''),
            'shipping_country' => old('shipping_country', $lastOrder?->shipping_country ?? 'United Kingdom'),
            'delivery_method' => $deliveryMethod,
        ];

        return view('checkout.show', compact('lines', 'summary', 'defaults'));
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'shipping_line1' => ['required', 'string', 'max:255'],
            'shipping_line2' => ['nullable', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_postcode' => ['required', 'string', 'max:20'],
            'shipping_country' => ['required', 'string', 'max:80'],
            'delivery_method' => ['required', Rule::in(['standard', 'express'])],
        ]);

        try {
            $order = $orders->placeOrder($data, $request->user());
        } catch (CheckoutException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $request->session()->put('last_order_id', $order->id);

        return redirect()
            ->route('order.thankyou', ['order' => $order->order_number])
            ->with('success', 'Thank you, your order has been placed.');
    }
}
