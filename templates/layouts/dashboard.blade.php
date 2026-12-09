<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Workspace | ZyrTradeHub' }}</title>
    @vite(['../static/css/app.css', '../static/js/app.js'])
</head>
<body>
    <nav class="navbar bg-white border-bottom sticky-top" aria-label="Account navigation">
        <div class="container-fluid px-3 px-lg-4">
            <button class="btn btn-light zyr-sidebar-toggle" type="button" data-sidebar-toggle aria-controls="zyrSidebar" aria-expanded="false" aria-label="Open workspace navigation">
                <i data-lucide="menu" aria-hidden="true"></i>
            </button>
            <x-brand class="ms-2 ms-lg-0" />
            <div class="ms-auto d-flex align-items-center gap-2">
                <button class="btn btn-light position-relative" type="button" aria-label="Notifications">
                    <i data-lucide="bell" width="18" aria-hidden="true"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success">0</span>
                </button>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">{{ auth()->user()->name }}</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item" type="submit">Log out</button></form></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="zyr-sidebar-shell">
        <aside class="zyr-sidebar offcanvas-lg offcanvas-start p-3" id="zyrSidebar" tabindex="-1" aria-labelledby="zyrSidebarLabel">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <span class="text-white small fw-bold text-uppercase" id="zyrSidebarLabel">Workspace</span>
                <button class="btn btn-sm btn-light d-lg-none" type="button" data-sidebar-close aria-label="Close workspace navigation"><i data-lucide="x" width="16" aria-hidden="true"></i></button>
            </div>
            <nav class="nav flex-column gap-1" aria-label="Workspace pages">
                <a class="nav-link" href="{{ route('dashboard') }}"><i data-lucide="layout-dashboard" width="17" aria-hidden="true"></i> Overview</a>
                @if(auth()->user()->hasRole('administrator'))
                    <a class="nav-link" href="{{ route('admin.vendors.index') }}"><i data-lucide="store" width="17" aria-hidden="true"></i> Vendors</a>
                    <a class="nav-link" href="{{ route('admin.customers.index') }}"><i data-lucide="users" width="17" aria-hidden="true"></i> Customers</a>
                    <a class="nav-link" href="{{ route('admin.taxonomy.index') }}"><i data-lucide="layers" width="17" aria-hidden="true"></i> Categories and units</a>
                    <a class="nav-link" href="{{ route('admin.products.index') }}"><i data-lucide="package" width="17" aria-hidden="true"></i> Products</a>
                    <a class="nav-link" href="{{ route('admin.orders.index') }}"><i data-lucide="shopping-bag" width="17" aria-hidden="true"></i> Orders</a>
                    <a class="nav-link" href="{{ route('admin.payments.index') }}"><i data-lucide="credit-card" width="17" aria-hidden="true"></i> Payments</a>
                    <a class="nav-link" href="{{ route('reports.admin') }}"><i data-lucide="chart-no-axes-combined" width="17" aria-hidden="true"></i> Reports</a>
                    <a class="nav-link" href="{{ route('admin.audit-logs.index') }}"><i data-lucide="shield-check" width="17" aria-hidden="true"></i> Audit activity</a>
                @elseif(auth()->user()->hasRole('vendor') && auth()->user()->vendorProfile?->status->value === 'approved')
                    <a class="nav-link" href="{{ route('vendor.products.index') }}"><i data-lucide="package" width="17" aria-hidden="true"></i> Products</a>
                    <a class="nav-link" href="{{ route('vendor.inventory.index') }}"><i data-lucide="boxes" width="17" aria-hidden="true"></i> Inventory</a>
                    <a class="nav-link" href="{{ route('vendor.orders.index') }}"><i data-lucide="shopping-bag" width="17" aria-hidden="true"></i> Orders</a>
                    <a class="nav-link" href="{{ route('vendor.payments.index') }}"><i data-lucide="credit-card" width="17" aria-hidden="true"></i> Payment proofs</a>
                    <a class="nav-link" href="{{ route('reports.vendor') }}"><i data-lucide="chart-no-axes-combined" width="17" aria-hidden="true"></i> Reports</a>
                    <a class="nav-link" href="{{ route('vendor.settings.edit') }}"><i data-lucide="settings" width="17" aria-hidden="true"></i> Settings</a>
                @else
                    <a class="nav-link" href="{{ route('marketplace.index') }}"><i data-lucide="shopping-bag" width="17" aria-hidden="true"></i> Marketplace</a>
                    <a class="nav-link" href="{{ route('customer.orders') }}"><i data-lucide="package-check" width="17" aria-hidden="true"></i> Order tracking</a>
                    <a class="nav-link" href="{{ route('cart.index') }}"><i data-lucide="shopping-cart" width="17" aria-hidden="true"></i> Cart</a>
                @endif
                <a class="nav-link" href="{{ route('profile.edit') }}"><i data-lucide="user-cog" width="17" aria-hidden="true"></i> Profile</a>
            </nav>
        </aside>
        <main class="zyr-main">
            <div class="container-fluid p-3 p-md-4 p-lg-5">
                <x-ui.errors />
                @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
