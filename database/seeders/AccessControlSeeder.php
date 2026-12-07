<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;

class AccessControlSeeder extends Seeder
{
    /**
     * @throws JsonException
     */
    public function run(): void
    {
        $permissionsData = json_decode(
            File::get(database_path('seeders/data/permissions.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $rolesData = json_decode(
            File::get(database_path('seeders/data/roles.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        DB::transaction(function () use ($permissionsData, $rolesData) {
            $permissions = collect($permissionsData)->mapWithKeys(function (array $attributes) {
                $permission = Permission::updateOrCreate(
                    ['name' => $attributes['name']],
                    ['description' => $attributes['description'] ?? null],
                );

                return [$permission->name => $permission];
            });

            foreach ($rolesData as $attributes) {
                $role = Role::updateOrCreate(
                    ['name' => $attributes['name']],
                    ['description' => $attributes['description'] ?? null],
                );

                $assignedPermissions = in_array('*', $attributes['permissions'], true)
                    ? $permissions
                    : $permissions->only($attributes['permissions']);

                $role->permissions()->sync($assignedPermissions->pluck('id')->all());
            }
        });
    }
}
