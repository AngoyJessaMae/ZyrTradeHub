<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function page(Request $request)
    {
        return view('cart.index');
    }

    public function entry(Request $request)
    {
        return $request->expectsJson()
            ? response()->json(['items' => $this->cart->stored($request, $request->user())])
            : $this->page($request);
    }

    public function index(Request $request)
    {
        return response()->json($this->cart->contents($request, $request->user()));
    }

    public function add(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'min:1']]);
        return response()->json($this->cart->add($request, $request->user(), (int) $data['product_id'], (int) $data['quantity']));
    }

    /** Backward-compatible endpoint retained for the Phase 3 cart isolation contract. */
    public function put(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'min:1']]);
        if (\App\Models\Product::query()->whereKey($data['product_id'])->exists()) {
            return $this->add($request);
        }
        $items = $this->cart->stored($request, $request->user());
        $items[(string) $data['product_id']] = (int) $data['quantity'];
        $request->session()->put('cart.user.'.$request->user()->getAuthIdentifier(), $items);
        return response()->json(['items' => $items]);
    }

    public function update(Request $request, int $productId)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        return response()->json($this->cart->update($request, $request->user(), $productId, (int) $data['quantity']));
    }

    public function updateMany(Request $request)
    {
        $data = $request->validate(['items' => ['required', 'array', 'min:1'], 'items.*.product_id' => ['required', 'integer'], 'items.*.quantity' => ['required', 'integer', 'min:1']]);
        return response()->json($this->cart->updateMany($request, $request->user(), $data['items']));
    }

    public function remove(Request $request, int $productId)
    {
        return response()->json($this->cart->remove($request, $request->user(), $productId));
    }

    public function clear(Request $request)
    {
        return response()->json($this->cart->clear($request, $request->user()));
    }
}
