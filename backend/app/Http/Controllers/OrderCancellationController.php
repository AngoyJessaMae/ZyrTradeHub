<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelOrderRequest;
use App\Models\Order;
use App\Services\OrderCancellationService;

class OrderCancellationController extends Controller
{
    public function __construct(private readonly OrderCancellationService $cancellations) {}

    public function __invoke(CancelOrderRequest $request, Order $order)
    {
        $this->cancellations->cancel($request->user(), $order);
        return redirect()->route('checkout.success', $order)->with('success', 'Order cancelled.');
    }
}