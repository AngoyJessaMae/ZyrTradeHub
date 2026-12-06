<?php
namespace App\Policies;
use App\Models\{User, VendorOrder};
class VendorOrderPolicy {
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, VendorOrder $order): bool { return $user->hasRole('vendor') && $order->vendor?->user_id === $user->id || $user->hasRole('customer') && $order->order?->customer?->user_id === $user->id; }
    public function update(User $user, VendorOrder $order): bool { return $user->hasRole('vendor') && $order->vendor?->user_id === $user->id && $user->vendorProfile?->status->value === 'approved'; }
}
