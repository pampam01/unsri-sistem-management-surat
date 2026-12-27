<?php

namespace App\Policies;

use App\Models\OutgoingLetter;
use App\Models\Unit;
use App\Models\User;

class OutgoingLetterPolicy
{
    public function view(User $user, OutgoingLetter $outgoing): bool
    {
        $fakultas = Unit::query()->find($outgoing->fakultas_id);
        if ($fakultas === null || ! $user->bolehAksesUnit($fakultas)) {
            return false;
        }

        return (bool) ($outgoing->capabilityConfig()['can_view'] ?? true);
    }

    public function updateMetadata(User $user, OutgoingLetter $outgoing): bool
    {
        if (! $this->view($user, $outgoing) || $outgoing->dibatalkan_pada !== null) {
            return false;
        }

        return (bool) ($outgoing->capabilityConfig()['can_edit_meta'] ?? false);
    }

    public function updateNumber(User $user, OutgoingLetter $outgoing): bool
    {
        // Issued official numbers can never be freely edited.
        return $outgoing->nomor_surat === null && $this->updateMetadata($user, $outgoing);
    }

    public function cancel(User $user, OutgoingLetter $outgoing): bool
    {
        if (! $this->view($user, $outgoing) || $outgoing->dibatalkan_pada !== null) {
            return false;
        }

        return (bool) ($outgoing->capabilityConfig()['can_cancel'] ?? false);
    }
}
