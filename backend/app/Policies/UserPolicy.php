<?php
namespace App\Policies;
use App\Models\{User};
class UserPolicy { public function manage(User $user): bool { return $user->hasRole('administrator'); } public function updateStatus(User $user, User $account): bool { return $this->manage($user) && $account->id !== $user->id && ! $account->hasRole('administrator'); } }
