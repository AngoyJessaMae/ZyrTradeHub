<?php

namespace App\Http\Controllers;

use App\Enums\{ProductStatus, VendorStatus};
use App\Models\{Category, Order, Payment, Product, Role, Unit, User, VendorProfile};
use App\Services\AdminMarketplaceService;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminMarketplaceController extends Controller
{
    public function __construct(private readonly AdminMarketplaceService $admin, private readonly AnalyticsService $analytics) {}

    public function dashboard(Request $request) { return view('admin.dashboard', ['analytics' => $this->analytics->adminDashboard($request->user())]); }

    public function vendors(Request $request)
    {
        $query = VendorProfile::with('user')->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner->where('business_name', 'like', '%'.$request->string('q').'%')->orWhereHas('user', fn ($user) => $user->where('email', 'like', '%'.$request->string('q').'%'))))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest();
        return view('admin.vendors.index', ['vendors' => $query->paginate(15)->withQueryString()]);
    }

    public function vendor(VendorProfile $vendor) { $vendor->load('user', 'products.inventory', 'vendorOrders.payment'); return view('admin.vendors.show', compact('vendor')); }
    public function approveVendor(Request $request, VendorProfile $vendor) { $this->authorize('manage', $vendor); $this->admin->approveVendor($request->user(), $vendor); return response()->json(['message' => 'Vendor application approved.']); }
    public function rejectVendor(Request $request, VendorProfile $vendor) { $this->authorize('manage', $vendor); $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]); $this->admin->rejectVendor($request->user(), $vendor, $data['reason']); return response()->json(['message' => 'Vendor application rejected.']); }
    public function suspendVendor(Request $request, VendorProfile $vendor) { $this->authorize('manage', $vendor); $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]); $this->admin->suspendVendor($request->user(), $vendor, $data['reason']); return response()->json(['message' => 'Vendor suspended. Existing orders and payments remain preserved for controlled resolution.']); }
    public function reactivateVendor(Request $request, VendorProfile $vendor) { $this->authorize('manage', $vendor); $this->admin->reactivateVendor($request->user(), $vendor); return response()->json(['message' => 'Vendor reactivated.']); }

    public function customers(Request $request)
    {
        $query = User::with('role')->whereHas('role', fn ($q) => $q->where('slug', 'customer'))->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'like', '%'.$request->string('q').'%')->orWhere('email', 'like', '%'.$request->string('q').'%')))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest();
        return view('admin.customers.index', ['customers' => $query->paginate(15)->withQueryString()]);
    }
    public function customerStatus(Request $request, User $user) { $this->authorize('updateStatus', $user); $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'disabled'])], 'reason' => ['nullable', 'string', 'max:1000']]); $this->admin->changeUserStatus($request->user(), $user, $data['status'], $data['reason'] ?? null); return response()->json(['message' => 'Customer account status updated.']); }

    public function taxonomy()
    {
        return view('admin.taxonomy.index', ['categories' => Category::withCount('products')->orderBy('name')->get(), 'units' => Unit::withCount('products')->orderBy('name')->get()]);
    }
    public function categoryStore(Request $request) { $this->authorize('manage', Category::class); $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['nullable', 'string', 'max:140', 'unique:categories,slug'], 'description' => ['nullable', 'string', 'max:1000'], 'parent_id' => ['nullable', 'exists:categories,id']]); $this->admin->saveCategory($request->user(), null, $data); return response()->json(['message' => 'Category created.']); }
    public function categoryUpdate(Request $request, Category $category) { $this->authorize('update', $category); $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['nullable', 'string', 'max:140', Rule::unique('categories', 'slug')->ignore($category->id)], 'description' => ['nullable', 'string', 'max:1000'], 'parent_id' => ['nullable', 'exists:categories,id'], 'is_active' => ['sometimes', 'boolean']]); $this->admin->saveCategory($request->user(), $category, $data); return response()->json(['message' => 'Category updated.']); }
    public function categoryArchive(Request $request, Category $category) { $this->authorize('update', $category); $this->admin->archiveCategory($request->user(), $category); return response()->json(['message' => 'Category archived without deleting historical references.']); }
    public function unitStore(Request $request) { $this->authorize('manage', Unit::class); $data = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:units,name'], 'abbreviation' => ['required', 'string', 'max:16', 'unique:units,abbreviation']]); $this->admin->saveUnit($request->user(), null, $data); return response()->json(['message' => 'Packaging unit created.']); }
    public function unitUpdate(Request $request, Unit $unit) { $this->authorize('update', $unit); $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('units', 'name')->ignore($unit->id)], 'abbreviation' => ['required', 'string', 'max:16', Rule::unique('units', 'abbreviation')->ignore($unit->id)], 'is_active' => ['sometimes', 'boolean']]); $this->admin->saveUnit($request->user(), $unit, $data); return response()->json(['message' => 'Packaging unit updated.']); }
    public function unitArchive(Request $request, Unit $unit) { $this->authorize('update', $unit); $this->admin->archiveUnit($request->user(), $unit); return response()->json(['message' => 'Packaging unit archived without deleting historical references.']); }

    public function products(Request $request)
    {
        $query = Product::with(['vendor', 'category', 'unit', 'inventory'])->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'like', '%'.$request->string('q').'%')->orWhere('sku', 'like', '%'.$request->string('q').'%')))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest();
        return view('admin.products.index', ['products' => $query->paginate(15)->withQueryString(), 'statuses' => ProductStatus::cases()]);
    }
    public function moderateProduct(Request $request, Product $product) { $this->authorize('moderate', $product); $data = $request->validate(['status' => ['required', Rule::enum(ProductStatus::class)], 'reason' => ['nullable', 'string', 'max:1000']]); $this->admin->moderateProduct($request->user(), $product, (string) $data['status'], $data['reason'] ?? null); return response()->json(['message' => 'Product moderation status updated.']); }

    public function orders(Request $request) { $query = Order::with('customer.user', 'vendorOrders.vendor', 'vendorOrders.payment')->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest(); return view('admin.orders.index', ['orders' => $query->paginate(15)->withQueryString()]); }
    public function payments(Request $request) { $query = Payment::with('vendorOrder.vendor', 'vendorOrder.order.customer.user', 'submissions')->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest(); return view('admin.payments.index', ['payments' => $query->paginate(15)->withQueryString()]); }
}
