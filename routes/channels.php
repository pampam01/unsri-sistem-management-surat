<?php

use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

Broadcast::channel('jabatan.{jabatanId}', function (User $user, int $jabatanId): bool {
    $position = Position::query()->find($jabatanId);
    if ($position === null) {
        return false;
    }

    return Gate::forUser($user)->allows('subscribeChannel', $position);
});
