<?php

namespace App\Http\Controllers\Staff;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        if (! array_key_exists($status, Order::STATUS_LABELS)) {
            $status = '';
        }

        $term = trim((string) $request->query('q', ''));
        $term = mb_substr($term, 0, 100);

        $query = Order::query()->withCount('items');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('order_number', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('customer_name', 'like', $like);
            });
        }

        $orders = $query
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('staff.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'term' => $term,
            'statusCounts' => $statusCounts,
            'statusLabels' => Order::STATUS_LABELS,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'mails', 'user']);

        return view('staff.orders.show', [
            'order' => $order,
            'statusLabels' => Order::STATUS_LABELS,
        ]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUS_LABELS))],
        ]);

        try {
            $orders->updateStatus($order, $data['status']);
        } catch (CheckoutException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('staff.orders.show', $order)
            ->with('success', 'Order '.$order->order_number.' is now '.strtolower(Order::STATUS_LABELS[$data['status']]).'.');
    }
}
