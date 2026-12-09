<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    public function index(Request $request)
    {
        $customerId = $request->user()->customerProfile?->id;
        abort_unless($customerId, 403);

        $orders = Order::query()
            ->with(['vendorOrders.vendor', 'vendorOrders.payment'])
            ->where('customer_id', $customerId)
            ->latest('placed_at')
            ->paginate(12)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }
}
