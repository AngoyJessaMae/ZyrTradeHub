<?php

namespace App\Services;

use App\Enums\{ProductStatus, VendorStatus};
use App\Models\{Product, User};
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'cart.user.';

    public function contents(Request $request, User $user): array
    {
        $stored = $this->stored($request, $user);
        $products = Product::query()->with(['vendor', 'unit', 'inventory', 'images'])
            ->whereIn('id', array_keys($stored))->get()->keyBy('id');
        $groups = [];
        $merchandiseSubtotal = 0.0;
        $invalid = [];

        foreach ($stored as $id => $quantity) {
            $product = $products->get((int) $id);
            if (! $product || ! $this->isAvailable($product)) {
                $invalid[] = ['product_id' => (int) $id, 'quantity' => $quantity, 'message' => 'This product is no longer available.'];
                continue;
            }
            $available = (int) $product->inventory->quantity;
            $lineTotal = round((float) $product->price * $quantity, 2);
            $merchandiseSubtotal += $lineTotal;
            $vendorId = (string) $product->vendor_id;
            $groups[$vendorId] ??= ['vendor_id' => $product->vendor_id, 'vendor_name' => $product->vendor->business_name, 'items' => [], 'subtotal' => 0.0];
            $image = $product->images->firstWhere('is_primary', true) ?: $product->images->first();
            $groups[$vendorId]['items'][] = [
                'product_id' => $product->id, 'name' => $product->name, 'slug' => $product->slug, 'sku' => $product->sku,
                'quantity' => $quantity, 'minimum_order_quantity' => (int) $product->minimum_order_quantity,
                'available_quantity' => $available, 'price' => (string) $product->price, 'unit' => $product->unit?->abbreviation,
                'line_total' => number_format($lineTotal, 2, '.', ''),
                'image_url' => $image ? asset('storage/'.$image->path) : null,
                'warning' => $quantity > $available ? 'Requested quantity exceeds current stock.' : null,
            ];
            $groups[$vendorId]['subtotal'] = round($groups[$vendorId]['subtotal'] + $lineTotal, 2);
        }

        return [
            'vendors' => array_values(array_map(fn ($group) => [...$group, 'subtotal' => number_format($group['subtotal'], 2, '.', '')], $groups)),
            'invalid_items' => $invalid,
            'merchandise_subtotal' => number_format($merchandiseSubtotal, 2, '.', ''),
            'item_count' => array_sum($stored),
        ];
    }

    public function add(Request $request, User $user, int $productId, int $quantity): array
    {
        $product = $this->product($productId);
        $this->assertQuantity($product, $quantity);
        $items = $this->stored($request, $user);
        $items[(string) $productId] = $quantity;
        $this->save($request, $user, $items);
        return $this->contents($request, $user);
    }

    public function update(Request $request, User $user, int $productId, int $quantity): array
    {
        $product = $this->product($productId);
        $this->assertQuantity($product, $quantity);
        $items = $this->stored($request, $user);
        if (! array_key_exists((string) $productId, $items)) $this->fail('Product is not in your cart.');
        $items[(string) $productId] = $quantity;
        $this->save($request, $user, $items);
        return $this->contents($request, $user);
    }

    public function updateMany(Request $request, User $user, array $requested): array
    {
        $items = $this->stored($request, $user);
        $next = $items;
        foreach ($requested as $item) {
            $productId = (int) $item['product_id'];
            $product = $this->product($productId);
            $this->assertQuantity($product, (int) $item['quantity']);
            if (! array_key_exists((string) $productId, $items)) $this->fail('Product is not in your cart.');
            $next[(string) $productId] = (int) $item['quantity'];
        }
        $this->save($request, $user, $next);
        return $this->contents($request, $user);
    }

    public function remove(Request $request, User $user, int $productId): array
    {
        $items = $this->stored($request, $user);
        unset($items[(string) $productId]);
        $this->save($request, $user, $items);
        return $this->contents($request, $user);
    }

    public function clear(Request $request, User $user): array
    {
        $this->save($request, $user, []);
        return $this->contents($request, $user);
    }

    public function stored(Request $request, User $user): array
    {
        return collect($request->session()->get(self::SESSION_KEY.$user->getAuthIdentifier(), []))
            ->filter(fn ($quantity, $id) => ctype_digit((string) $id) && filter_var($quantity, FILTER_VALIDATE_INT) !== false && (int) $quantity > 0)
            ->mapWithKeys(fn ($quantity, $id) => [(string) (int) $id => (int) $quantity])->all();
    }

    private function save(Request $request, User $user, array $items): void
    {
        $request->session()->put(self::SESSION_KEY.$user->getAuthIdentifier(), $items);
        $request->session()->save();
    }

    private function product(int $productId): Product
    {
        $product = Product::query()->with('inventory')->whereKey($productId)->first();
        if (! $product || ! $this->isAvailable($product)) $this->fail('This product is no longer available.');
        return $product;
    }

    private function isAvailable(Product $product): bool
    {
        return $product->status === ProductStatus::Active && $product->vendor?->status === VendorStatus::Approved && $product->inventory !== null;
    }

    private function assertQuantity(Product $product, int $quantity): void
    {
        if ($quantity < 1) $this->fail('Quantity must be a positive integer.');
        if ($quantity < (int) $product->minimum_order_quantity) $this->fail('Quantity must meet the minimum order quantity of '.$product->minimum_order_quantity.'.');
        if ($quantity > (int) $product->inventory->quantity) $this->fail('Requested quantity exceeds current stock.');
    }

    private function fail(string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message, 'errors' => ['cart' => [$message]]], 422));
    }
}
