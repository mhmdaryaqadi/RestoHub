<?php

namespace App\Policies;

use App\Models\ModifierGroup;
use App\Models\User;

class ModifierGroupPolicy
{
    public function viewAny(User $user): bool { return $user->isAdmin(); }
    public function view(User $user, ModifierGroup $modifierGroup): bool { return $user->isAdmin(); }
    public function create(User $user): bool { return $user->isAdmin(); }
    public function update(User $user, ModifierGroup $modifierGroup): bool { return $user->isAdmin(); }
    public function delete(User $user, ModifierGroup $modifierGroup): bool { return $user->isAdmin(); }
    public function deleteAny(User $user): bool { return $user->isAdmin(); }
}
