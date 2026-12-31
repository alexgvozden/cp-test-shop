<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DiscountCode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DiscountController extends Controller
{
    public function index(): View
    {
        $discounts = DiscountCode::orderByDesc('is_active')
            ->orderByDesc('expires_at')
            ->orderBy('code')
            ->get();

        return view('staff.discounts.index', compact('discounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $values = $this->validated($request);

        DiscountCode::create($values + ['used_count' => 0]);

        return redirect()
            ->route('staff.discounts.index')
            ->with('success', 'Discount code '.$values['code'].' created.');
    }

    public function update(Request $request, DiscountCode $discount): RedirectResponse
    {
        $values = $this->validated($request, $discount);
        $discount->update($values);

        return redirect()
            ->route('staff.discounts.index')
            ->with('success', 'Discount code '.$discount->code.' saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?DiscountCode $discount = null): array
    {
        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('discount_codes', 'code')->ignore($discount?->id),
            ],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'string', 'max:12'],
            'min_order' => ['nullable', 'string', 'max:12'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['required', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Use letters, numbers, dashes or underscores only.',
            'max_uses.integer' => 'Enter a whole number of uses, or leave it blank for no limit.',
            'max_uses.min' => 'Enter at least 1 use, or leave it blank for no limit.',
        ]);

        $code = strtoupper(trim($data['code']));

        if ($data['type'] === 'percent') {
            $percent = filter_var(trim($data['value']), FILTER_VALIDATE_INT);
            if ($percent === false || $percent < 1 || $percent > 100) {
                throw ValidationException::withMessages(['value' => 'Enter a whole number from 1 to 100 for a percentage off.']);
            }
            $value = $percent;
        } else {
            $cents = pounds_to_cents($data['value']);
            if ($cents === null || $cents < 1) {
                throw ValidationException::withMessages(['value' => 'Enter the amount off in pounds, for example 5.00.']);
            }
            $value = $cents;
        }

        $minOrderRaw = trim((string) ($data['min_order'] ?? ''));
        if ($minOrderRaw === '') {
            $minOrder = 0;
        } else {
            $minOrder = pounds_to_cents($minOrderRaw);
            if ($minOrder === null) {
                throw ValidationException::withMessages(['min_order' => 'Enter the smallest order in pounds, for example 20.00.']);
            }
        }

        return [
            'code' => $code,
            'type' => $data['type'],
            'value' => $value,
            'min_order_cents' => $minOrder,
            'expires_at' => Carbon::parse($data['expires_at'])->endOfDay(),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
