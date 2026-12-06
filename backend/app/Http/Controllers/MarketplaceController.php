<?php

namespace App\Http\Controllers;

use App\Enums\{ProductStatus, VendorStatus};
use App\Models\{Category, Product, VendorProfile};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $products = $this->catalogQuery($filters)->paginate($filters['per_page'])->withQueryString();

        return view('marketplace.index', [
            'products' => $products,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'vendors' => VendorProfile::query()->where('status', VendorStatus::Approved->value)->orderBy('business_name')->get(),
            'filters' => $filters,
        ]);
    }

    public function catalog(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $products = $this->catalogQuery($filters)->paginate($filters['per_page'])->withQueryString();

        return response()->json([
            'data' => $products->getCollection()->map(fn (Product $product) => $this->productPayload($product))->values(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ],
        ]);
    }

    public function product(string $slug)
    {
        $product = $this->catalogQuery()->where('products.slug', $slug)->with([
            'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('sort_order'),
            'reviews' => fn ($query) => $query->whereNotNull('verified_at')->with('customer.user')->latest('verified_at'),
        ])->firstOrFail();

        $related = $this->catalogQuery()->where('products.id', '!=', $product->id)
            ->where('products.category_id', $product->category_id)->limit(4)->get();

        return view('marketplace.product', compact('product', 'related'));
    }

    public function vendor(string $slug)
    {
        $vendor = VendorProfile::query()->where('slug', $slug)->where('status', VendorStatus::Approved->value)->with('user')->firstOrFail();
        $products = $this->catalogQuery()->where('products.vendor_id', $vendor->id)->paginate(12)->withQueryString();

        return view('marketplace.vendor', compact('vendor', 'products'));
    }

    private function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendor_profiles,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'in:1,2,3,4,5'],
            'stock' => ['nullable', 'in:in_stock,low_stock,out_of_stock'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,name,rating'],
            'per_page' => ['nullable', 'integer', 'in:1,12,24,48'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if (isset($data['min_price'], $data['max_price']) && $data['min_price'] > $data['max_price']) {
            abort(422, 'The minimum price must not exceed the maximum price.');
        }

        return array_merge([
            'q' => null, 'category_id' => null, 'vendor_id' => null, 'min_price' => null,
            'max_price' => null, 'min_rating' => null, 'stock' => null, 'sort' => 'newest', 'per_page' => 12,
        ], $data);
    }

    private function catalogQuery(array $filters = [])
    {
        $query = Product::query()->with(['vendor', 'category', 'unit', 'inventory', 'images'])
            ->withAvg(['reviews as verified_rating_avg' => fn ($review) => $review->whereNotNull('verified_at')], 'rating')
            ->withCount(['reviews as verified_reviews_count' => fn ($review) => $review->whereNotNull('verified_at')])
            ->where('products.status', ProductStatus::Active->value)
            ->whereHas('vendor', fn ($vendor) => $vendor->where('status', VendorStatus::Approved->value));

        if ($filters === []) return $query;
        if ($filters['q']) $query->where(fn ($q) => $q->where('name', 'like', '%'.$filters['q'].'%')->orWhere('sku', 'like', '%'.$filters['q'].'%')->orWhere('description', 'like', '%'.$filters['q'].'%'));
        if ($filters['category_id']) $query->where('category_id', $filters['category_id']);
        if ($filters['vendor_id']) $query->where('vendor_id', $filters['vendor_id']);
        if ($filters['min_price'] !== null) $query->where('price', '>=', $filters['min_price']);
        if ($filters['max_price'] !== null) $query->where('price', '<=', $filters['max_price']);
        if ($filters['min_rating'] !== null) $query->whereRaw('(select avg(rating) from reviews where reviews.product_id = products.id and reviews.verified_at is not null and reviews.deleted_at is null) >= ?', [$filters['min_rating']]);
        if ($filters['stock']) {
            $query->whereHas('inventory', function ($inventory) use ($filters) {
                if ($filters['stock'] === 'out_of_stock') $inventory->where('quantity', 0);
                if ($filters['stock'] === 'in_stock') $inventory->where('quantity', '>', 0);
                if ($filters['stock'] === 'low_stock') $inventory->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'low_stock_threshold');
            });
        }

        return match ($filters['sort']) {
            'price_asc' => $query->orderBy('price')->orderBy('name'),
            'price_desc' => $query->orderByDesc('price')->orderBy('name'),
            'name' => $query->orderBy('name'),
            'rating' => $query->orderByDesc('verified_rating_avg')->orderByDesc('verified_reviews_count')->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderByDesc('created_at'),
        };
    }

    private function productPayload(Product $product): array
    {
        $quantity = (int) ($product->inventory?->quantity ?? 0);
        $threshold = (int) ($product->inventory?->low_stock_threshold ?? 0);
        $image = $product->images->firstWhere('is_primary', true) ?: $product->images->first();

        return [
            'id' => $product->id, 'slug' => $product->slug, 'name' => $product->name, 'sku' => $product->sku,
            'description' => str_starts_with(strtolower(trim((string) $product->description)), 'fictional demonstration product') ? null : $product->description, 'price' => (string) $product->price,
            'minimum_order_quantity' => $product->minimum_order_quantity, 'unit' => $product->unit?->abbreviation,
            'category' => $product->category?->name, 'vendor' => ['name' => $product->vendor?->business_name, 'slug' => $product->vendor?->slug],
            'image_url' => $image ? Storage::disk('public')->url($image->path) : null,
            'quantity' => $quantity, 'stock_status' => $quantity === 0 ? 'out_of_stock' : ($quantity <= $threshold ? 'low_stock' : 'in_stock'),
            'verified_rating_avg' => $product->verified_rating_avg ? round((float) $product->verified_rating_avg, 1) : null,
            'verified_reviews_count' => (int) ($product->verified_reviews_count ?? 0),
        ];
    }
}
