<?php

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

class UnitPolicy
{
    public function view(User $user, Unit $unit): bool
    {
        return $user->adalahSuperAdmin() || $user->bolehAksesUnit($unit);
    }

    public function manage(User $user): bool
    {
        return $user->adalahSuperAdmin();
    }
}
