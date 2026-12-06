<?php
namespace App\Policies;
use App\Models\{Unit, User};
class UnitPolicy { public function manage(User $user): bool { return $user->hasRole('administrator'); } public function update(User $user, Unit $unit): bool { return $this->manage($user); } }
