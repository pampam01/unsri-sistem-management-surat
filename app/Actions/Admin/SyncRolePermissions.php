<?php

namespace App\Actions\Admin;

use App\Models\Role;
use Illuminate\Support\Facades\DB;

class SyncRolePermissions
{
    /**
     * @param  list<int>  $permissionIds
     */
    public function handle(Role $role, array $permissionIds): Role
    {
        return DB::transaction(static function () use ($role, $permissionIds): Role {
            $role->izin()->sync($permissionIds);

            return $role;
        }, 3);
    }
}
