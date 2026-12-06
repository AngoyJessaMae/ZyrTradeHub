<?php
namespace App\Policies;
use App\Models\{PaymentSubmission, User};
class PaymentSubmissionPolicy {
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, PaymentSubmission $proof): bool { return $proof->payment?->vendorOrder?->vendor?->user_id === $user->id || $proof->payment?->vendorOrder?->order?->customer?->user_id === $user->id; }
    public function create(User $user): bool { return $user->hasRole('customer'); }
    public function update(User $user, PaymentSubmission $proof): bool { return $proof->payment?->vendorOrder?->vendor?->user_id === $user->id && $user->hasRole('vendor'); }
    public function verify(User $user, PaymentSubmission $proof): bool { return $user->hasRole('vendor') && $user->vendorProfile?->status?->value === 'approved' && $proof->payment?->vendorOrder?->vendor?->user_id === $user->id; }
}
