<?php
namespace App\Policies;
use App\Models\{Product, User};
class ProductPolicy {
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, Product $product): bool { return $product->status->value === 'active' || $product->vendor?->user_id === $user->id; }
    public function create(User $user): bool { return $user->hasRole('vendor') && $user->vendorProfile?->status->value === 'approved'; }
    public function update(User $user, Product $product): bool { return $user->hasRole('vendor') && $user->vendorProfile?->status->value === 'approved' && $product->vendor?->user_id === $user->id; }
    public function delete(User $user, Product $product): bool { return $this->update($user, $product); }
    public function moderate(User $user, Product $product): bool { return $user->hasRole('administrator'); }
}
