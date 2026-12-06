<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Services\AnalyticsService;
use App\Models\{Order, User};
use App\Services\CartService;
class DashboardController extends Controller {
    public function index(Request $request) {
        $user = $request->user();
        if ($user->hasRole('administrator')) return redirect()->route('admin.dashboard');
        if ($user->hasRole('vendor')) return $user->vendorProfile?->status->value === 'approved' ? redirect()->route('vendor.dashboard') : redirect()->route('vendor.application');
        return redirect()->route('customer.dashboard');
    }
    public function admin(Request $request, AnalyticsService $analytics) { return view('admin.dashboard', ['analytics' => $analytics->adminDashboard($request->user())]); }
    public function customer(Request $request, CartService $cart) { $user = $request->user(); $customerId = $user->customerProfile?->id; return view('dashboard.customer', ['cartItems' => $cart->contents($request, $user)['item_count'], 'openOrders' => $customerId ? Order::where('customer_id', $customerId)->whereNotIn('status', ['completed', 'cancelled', 'refunded'])->count() : 0, 'savedAddresses' => $user->addresses()->count(), 'accountStatus' => ucfirst($user->status)]); }
    public function vendor(Request $request, AnalyticsService $analytics) { return view('dashboard.vendor', ['analytics' => $analytics->vendorDashboard($request->user())]); }
    public function application(Request $request) { return view('vendor.application', ['profile' => $request->user()->vendorProfile]); }
}
