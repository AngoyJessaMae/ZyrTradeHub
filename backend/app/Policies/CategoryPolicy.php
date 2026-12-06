<?php
namespace App\Policies;
use App\Models\{Category, User};
class CategoryPolicy { public function manage(User $user): bool { return $user->hasRole('administrator'); } public function update(User $user, Category $category): bool { return $this->manage($user); } }
