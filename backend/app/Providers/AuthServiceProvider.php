<?php

namespace App\Providers;

use App\Models\{Address, Inventory, Order, PaymentSubmission, Product, Review, VendorOrder};
use App\Policies\{AddressPolicy, InventoryPolicy, OrderPolicy, PaymentSubmissionPolicy, ProductPolicy, ReviewPolicy, VendorOrderPolicy};
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Product::class => ProductPolicy::class,
        Inventory::class => InventoryPolicy::class,
        Order::class => OrderPolicy::class,
        VendorOrder::class => VendorOrderPolicy::class,
        PaymentSubmission::class => PaymentSubmissionPolicy::class,
        Address::class => AddressPolicy::class,
        Review::class => ReviewPolicy::class,
    ];

    public function boot(): void { $this->registerPolicies(); }
}
