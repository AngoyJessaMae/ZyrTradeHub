<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\{Address, Order};
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function page(Request $request)
    {
        $user = $request->user();
        return view('checkout.index', [
            'addresses' => Address::where('user_id', $user->id)->orderByDesc('is_default')->orderBy('label')->get(),
            'quote' => $this->checkout->quote($request, $user),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function quote(Request $request)
    {
        return response()->json($this->checkout->quote($request, $request->user(), $request->input('vendors')));
    }

    public function store(CheckoutRequest $request)
    {
        $result = $this->checkout->checkout($request, $request->user(), $request->validated());
        $duplicate = (bool) ($result['duplicate'] ?? false);
        unset($result['duplicate']);
        return response()->json($result, $duplicate ? 200 : 201);
    }

    public function success(Request $request, Order $order)
    {
        abort_unless($order->customer_id === $request->user()->customerProfile?->id, 403);
        $order->load('vendorOrders.vendor', 'vendorOrders.payment');
        return view('checkout.success', compact('order'));
    }
}
