<?php

namespace App\Services;

use App\Enums\{OrderStatus, PaymentStatus, ProductStatus, VendorStatus};
use App\Models\{AuditLog, Inventory, Order, Product, User, VendorOrder, VendorProfile};
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public const REPORTING_TIMEZONE = 'Asia/Manila';

    public function vendorDashboard(User $user, string $period = 'daily', ?string $from = null, ?string $to = null): array
    {
        abort_unless($user->hasRole('vendor') && $user->vendorProfile?->status === VendorStatus::Approved, 403);
        [$start, $end, $buckets] = $this->window($period, $from, $to);
        $vendorId = $user->vendorProfile->id;
        $orders = VendorOrder::query()->where('vendor_id', $vendorId)->whereBetween('updated_at', [$start->utc(), $end->utc()]);
        $recognized = $this->recognizedOrders($vendorId, $start, $end);
        $recognizedTotals = (clone $recognized)->selectRaw('COALESCE(SUM(subtotal), 0) AS merchandise, COALESCE(SUM(shipping_total), 0) AS delivery')->first();
        $activeProducts = Product::where('vendor_id', $vendorId)->where('status', ProductStatus::Active->value);
        $metrics = [
            'recognized_merchandise_sales' => $this->money($recognizedTotals->merchandise),
            'delivery_charges' => $this->money($recognizedTotals->delivery),
            'total_orders' => (clone $orders)->count(),
            'pending_orders' => (clone $orders)->where('status', OrderStatus::Pending->value)->count(),
            'completed_orders' => (clone $orders)->where('status', OrderStatus::Completed->value)->count(),
            'active_products' => (clone $activeProducts)->count(),
            'low_stock_products' => Inventory::whereHas('product', fn ($q) => $q->where('vendor_id', $vendorId)->where('status', ProductStatus::Active->value))->whereColumn('quantity', '<=', 'low_stock_threshold')->where('quantity', '>', 0)->count(),
            'out_of_stock_products' => Inventory::whereHas('product', fn ($q) => $q->where('vendor_id', $vendorId)->where('status', ProductStatus::Active->value))->where('quantity', 0)->count(),
        ];
        return ['period' => $period, 'from' => $start->toDateString(), 'to' => $end->toDateString(), 'metrics' => $metrics, 'charts' => ['revenue' => $this->revenueChart($recognized, $buckets, $period), 'order_status' => $this->statusChart((clone $orders), $period)], 'best_selling' => $this->bestSelling($vendorId, $start, $end), 'recent_orders' => $this->recentVendorOrders($vendorId)];
    }

    public function adminDashboard(User $user, string $period = 'daily', ?string $from = null, ?string $to = null): array
    {
        abort_unless($user->hasRole('administrator'), 403);
        [$start, $end, $buckets] = $this->window($period, $from, $to);
        $allOrders = VendorOrder::query()->whereBetween('updated_at', [$start->utc(), $end->utc()]);
        $recognized = $this->recognizedOrders(null, $start, $end);
        $recognizedTotals = (clone $recognized)->selectRaw('COALESCE(SUM(subtotal), 0) AS merchandise, COALESCE(SUM(shipping_total), 0) AS delivery')->first();
        $gross = (clone $allOrders)->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])->selectRaw('COALESCE(SUM(grand_total), 0) AS value, COALESCE(SUM(shipping_total), 0) AS delivery')->first();
        $metrics = [
            'active_vendors' => VendorProfile::where('status', VendorStatus::Approved->value)->count(),
            'pending_vendor_approvals' => VendorProfile::where('status', VendorStatus::Pending->value)->count(),
            'customers' => User::whereHas('role', fn ($q) => $q->where('slug', 'customer'))->count(),
            'active_products' => Product::where('status', ProductStatus::Active->value)->whereHas('vendor', fn ($q) => $q->where('status', VendorStatus::Approved->value))->count(),
            'total_vendor_orders' => (clone $allOrders)->count(),
            'gross_order_value' => $this->money($gross->value),
            'recognized_marketplace_sales' => $this->money($recognizedTotals->merchandise),
            'delivery_charges' => $this->money($recognizedTotals->delivery),
        ];
        return ['period' => $period, 'from' => $start->toDateString(), 'to' => $end->toDateString(), 'metrics' => $metrics, 'charts' => ['sales' => $this->revenueChart($recognized, $buckets, $period), 'order_status' => $this->statusChart(Order::query()->whereBetween('updated_at', [$start->utc(), $end->utc()]), $period)], 'vendor_performance' => $this->vendorPerformance($start, $end), 'recent_activity' => AuditLog::with('user')->latest('created_at')->limit(8)->get()->map(fn ($log) => ['action' => $log->action, 'actor' => $log->user?->name, 'created_at' => $log->created_at?->timezone(self::REPORTING_TIMEZONE)->format('M j, Y g:i A')])->values()->all()];
    }

    private function recognizedOrders(?int $vendorId, CarbonImmutable $start, CarbonImmutable $end)
    {
        return VendorOrder::query()->where('status', OrderStatus::Completed->value)->where('payment_status', PaymentStatus::Verified->value)->whereBetween('updated_at', [$start->utc(), $end->utc()])->when($vendorId, fn ($q) => $q->where('vendor_id', $vendorId));
    }

    private function revenueChart($query, array $buckets, string $period): array
    {
        $offset = CarbonImmutable::now(self::REPORTING_TIMEZONE)->format('P');
        $format = $period === 'monthly' ? '%Y-%m' : '%Y-%m-%d';
        $rows = (clone $query)->selectRaw("DATE_FORMAT(CONVERT_TZ(updated_at, '+00:00', ?), ?) AS bucket, COALESCE(SUM(subtotal), 0) AS merchandise, COALESCE(SUM(shipping_total), 0) AS delivery", [$offset, $format])->groupBy('bucket')->get()->keyBy('bucket');
        return ['labels' => array_column($buckets, 'label'), 'datasets' => [['label' => 'Recognized merchandise sales', 'data' => array_map(fn ($bucket) => (float) ($rows[$bucket['key']]->merchandise ?? 0), $buckets)], ['label' => 'Delivery charges', 'data' => array_map(fn ($bucket) => (float) ($rows[$bucket['key']]->delivery ?? 0), $buckets)]]];
    }

    private function statusChart($query, string $period): array
    {
        $rows = (clone $query)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $statuses = array_column(OrderStatus::cases(), 'value');
        return ['labels' => array_map(fn ($status) => ucfirst($status), $statuses), 'datasets' => [['label' => 'Orders', 'data' => array_map(fn ($status) => (int) ($rows[$status] ?? 0), $statuses)]]];
    }

    private function bestSelling(int $vendorId, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return DB::table('order_items')->join('vendor_orders', 'vendor_orders.id', '=', 'order_items.vendor_order_id')->where('vendor_orders.vendor_id', $vendorId)->where('vendor_orders.status', OrderStatus::Completed->value)->where('vendor_orders.payment_status', PaymentStatus::Verified->value)->whereBetween('vendor_orders.updated_at', [$start->utc(), $end->utc()])->select('order_items.product_id', 'order_items.product_name_snapshot')->selectRaw('SUM(order_items.quantity) AS quantity, SUM(order_items.line_total) AS merchandise')->groupBy('order_items.product_id', 'order_items.product_name_snapshot')->orderByDesc('quantity')->limit(5)->get()->map(fn ($row) => ['product_id' => $row->product_id, 'name' => $row->product_name_snapshot, 'quantity' => (int) $row->quantity, 'merchandise' => $this->money($row->merchandise)])->values()->all();
    }

    private function vendorPerformance(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return VendorOrder::query()->with('vendor')->whereBetween('updated_at', [$start->utc(), $end->utc()])->select('vendor_id')->selectRaw('COUNT(*) AS orders, SUM(CASE WHEN status NOT IN (?, ?) THEN grand_total ELSE 0 END) AS gross, SUM(CASE WHEN status = ? AND payment_status = ? THEN subtotal ELSE 0 END) AS recognized', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value, OrderStatus::Completed->value, PaymentStatus::Verified->value])->groupBy('vendor_id')->orderByDesc('recognized')->limit(10)->get()->map(fn ($row) => ['vendor_id' => $row->vendor_id, 'vendor' => $row->vendor?->business_name, 'orders' => (int) $row->orders, 'gross' => $this->money($row->gross), 'recognized' => $this->money($row->recognized)])->values()->all();
    }

    private function recentVendorOrders(int $vendorId): array
    {
        return VendorOrder::with('order.customer.user')->where('vendor_id', $vendorId)->latest('created_at')->limit(8)->get()->map(fn ($order) => ['id' => $order->id, 'processing_url' => route('vendor.orders.processing', $order), 'order_number' => $order->vendor_order_number, 'customer' => $order->order?->customer?->user?->name, 'status' => $order->status->value, 'payment_status' => $order->payment_status->value, 'total' => $this->money($order->grand_total), 'created_at' => $order->created_at?->timezone(self::REPORTING_TIMEZONE)->format('M j, Y g:i A')])->values()->all();
    }

    private function window(string $period, ?string $from, ?string $to): array
    {
        $period = in_array($period, ['daily', 'monthly'], true) ? $period : 'daily';
        $today = CarbonImmutable::now(self::REPORTING_TIMEZONE);
        if ($period === 'monthly') { $start = $from ? CarbonImmutable::parse($from, self::REPORTING_TIMEZONE)->startOfMonth() : $today->subMonths(11)->startOfMonth(); $end = $to ? CarbonImmutable::parse($to, self::REPORTING_TIMEZONE)->endOfMonth() : $today->endOfMonth(); }
        else { $start = $from ? CarbonImmutable::parse($from, self::REPORTING_TIMEZONE)->startOfDay() : $today->subDays(13)->startOfDay(); $end = $to ? CarbonImmutable::parse($to, self::REPORTING_TIMEZONE)->endOfDay() : $today->endOfDay(); }
        $buckets = [];
        foreach (CarbonPeriod::create($start, $period === 'monthly' ? '1 month' : '1 day', $end) as $date) { $local = CarbonImmutable::instance($date); $buckets[] = ['key' => $period === 'monthly' ? $local->format('Y-m') : $local->format('Y-m-d'), 'label' => $period === 'monthly' ? $local->format('M Y') : $local->format('M j')]; }
        return [$start, $end, $buckets];
    }

    private function money(mixed $value): string { return number_format((float) $value, 2, '.', ''); }
}
