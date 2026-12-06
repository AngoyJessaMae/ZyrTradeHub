<?php
namespace App\Policies;
use App\Models\{Order, User};
class OrderPolicy {
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, Order $order): bool { return ($user->hasRole('customer') && $order->customer?->user_id === $user->id); }
    public function cancel(User $user, Order $order): bool { return $user->hasRole('customer') && $order->customer?->user_id === $user->id; }
    public function update(User $user, Order $order): bool { return false; }
}
