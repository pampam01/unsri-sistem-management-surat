<?php

namespace App\Policies;

use App\Models\LetterCopy;
use App\Models\User;

class LetterCopyPolicy
{
    public function view(User $user, LetterCopy $copy): bool
    {
        $position = $copy->jabatanPenerima;

        return $position !== null && $user->penugasanAktif($position)->exists();
    }

    // Spec §1 & §2.7 (U07): CC context is strictly read-only.
    public function transfer(User $user, LetterCopy $copy): bool
    {
        return false;
    }

    public function updateStatus(User $user, LetterCopy $copy): bool
    {
        return false;
    }

    public function upload(User $user, LetterCopy $copy): bool
    {
        return false;
    }

    public function complete(User $user, LetterCopy $copy): bool
    {
        return false;
    }
}
