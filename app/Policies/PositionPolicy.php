<?php

namespace App\Policies;

use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    public function view(User $user, Position $position): bool
    {
        if ($user->adalahSuperAdmin()) {
            return true;
        }

        return $position->unit !== null && $user->bolehAksesUnit($position->unit);
    }

    public function manage(User $user): bool
    {
        return $user->adalahSuperAdmin();
    }

    public function subscribeChannel(User $user, Position $position): bool
    {
        return $user->bolehLanggananKanalJabatan($position);
    }
}
