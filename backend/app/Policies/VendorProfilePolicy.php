<?php
namespace App\Policies;
use App\Models\{User, VendorProfile};
class VendorProfilePolicy { public function manage(User $user): bool { return $user->hasRole('administrator'); } public function view(User $user, VendorProfile $vendor): bool { return $user->hasRole('administrator') || ($user->hasRole('vendor') && $vendor->user_id === $user->id); } }
