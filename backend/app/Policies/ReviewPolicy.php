<?php
namespace App\Policies;
use App\Models\{Review, User};
class ReviewPolicy {
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, Review $review): bool { return $review->customer?->user_id === $user->id || $review->product?->vendor?->user_id === $user->id; }
    public function create(User $user): bool { return $user->hasRole('customer'); }
    public function update(User $user, Review $review): bool { return $review->customer?->user_id === $user->id; }
}
