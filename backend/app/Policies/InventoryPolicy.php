<?php
namespace App\Policies;
use App\Models\{Inventory, User};
class InventoryPolicy {
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, Inventory $inventory): bool { return $inventory->product?->vendor?->user_id === $user->id; }
    public function update(User $user, Inventory $inventory): bool { return $this->view($user, $inventory) && $user->vendorProfile?->status->value === 'approved'; }
}
