<?php

namespace App\Policies;

use App\Models\{Payment, User};

class PaymentPolicy
{
    public function before(User $user): ?bool { return $user->hasRole('administrator') ? true : null; }
    public function view(User $user, Payment $payment): bool { return ($user->hasRole('customer') && $payment->vendorOrder?->order?->customer?->user_id === $user->id) || ($user->hasRole('vendor') && $payment->vendorOrder?->vendor?->user_id === $user->id); }
    public function submit(User $user, Payment $payment): bool { return $user->hasRole('customer') && $payment->vendorOrder?->order?->customer?->user_id === $user->id; }
    public function verify(User $user, Payment $payment): bool { return $user->hasRole('vendor') && $user->vendorProfile?->status?->value === 'approved' && $payment->vendorOrder?->vendor?->user_id === $user->id; }
    public function collect(User $user, Payment $payment): bool { return $this->verify($user, $payment); }
    public function refund(User $user, Payment $payment): bool { return $this->verify($user, $payment); }
}
