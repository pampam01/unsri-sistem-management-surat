<?php

namespace App\Actions\Admin;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ToggleReferenceMaster
{
    public function handle(string $jenis, int $id): object
    {
        if (! isset(SaveReferenceMaster::REGISTRY[$jenis])) {
            throw new InvalidArgumentException("Jenis master data '{$jenis}' tidak dikenal.");
        }

        $modelClass = SaveReferenceMaster::REGISTRY[$jenis]['model'];

        return DB::transaction(static function () use ($modelClass, $id): object {
            $record = $modelClass::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $record->update(['aktif' => ! $record->aktif]);

            return $record;
        }, 3);
    }
}
