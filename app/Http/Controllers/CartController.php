<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(): View
    {
        $lines = cart()->items();
        $summary = cart()->summary();

        return view('cart.index', compact('lines', 'summary'));
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'grind' => ['nullable', 'string', 'max:60'],
        ]);

        $result = cart()->add(
            (int) $data['variant_id'],
            (int) $data['qty'],
            $data['grind'] ?? null,
        );

        if (! $result['ok']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route('cart.index')->with('success', $result['message']);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $notices = cart()->updateQuantities($data['quantities']);

        if ($notices !== []) {
            return redirect()->route('cart.index')->with('error', implode(' ', $notices));
        }

        return redirect()->route('cart.index')->with('success', 'Your cart has been updated.');
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string'],
        ]);

        cart()->remove($data['key']);

        return redirect()->route('cart.index')->with('success', 'Item removed from your cart.');
    }

    public function applyDiscount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ]);

        $result = cart()->applyDiscount($data['code']);

        return redirect()
            ->route('cart.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function removeDiscount(): RedirectResponse
    {
        cart()->removeDiscount();

        return redirect()->route('cart.index')->with('success', 'Discount code removed.');
    }
}
