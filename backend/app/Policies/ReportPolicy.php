<?php
namespace App\Policies;
use App\Models\User;
class ReportPolicy {
    public function view(User $user, ?int $vendorId = null): bool { return $user->hasRole('administrator') || ($user->hasRole('vendor') && $user->vendorProfile?->id === $vendorId && $user->vendorProfile?->status?->value === 'approved'); }
    public function vendorReport(User $user, ?int $vendorId = null): bool { return $user->hasRole('vendor') && $user->vendorProfile?->id === $vendorId && $user->vendorProfile?->status?->value === 'approved'; }
    public function adminReport(User $user): bool { return $user->hasRole('administrator'); }
    public function export(User $user, ?int $vendorId = null): bool { return $vendorId === null ? $this->adminReport($user) : $this->vendorReport($user, $vendorId); }
}
