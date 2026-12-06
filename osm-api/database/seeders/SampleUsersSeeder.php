<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SampleUsersSeeder extends Seeder
{
    public function run(): void
    {
        $adminConfig = config('seeders.admin_user');
        $users = [
            [
                'role_slug' => 'admin',
                'name' => 'System Admin',
                'email' => $adminConfig['email'],
                'password' => $adminConfig['password'],
            ],
            [
                'role_slug' => 'manager',
                'name' => 'Operations Manager',
                'email' => 'manager@oms.local',
                'password' => $adminConfig['password'],
            ],
            [
                'role_slug' => 'staff',
                'name' => 'Order Staff',
                'email' => 'staff@oms.local',
                'password' => $adminConfig['password'],
            ],
        ];

        if (blank($adminConfig['password'])) {
            throw new \RuntimeException('Set SEED_ADMIN_PASSWORD before running the sample user seeder.');
        }

        DB::transaction(function () use ($users) {
            foreach ($users as $item) {
                $role = Role::where('slug', $item['role_slug'])->firstOrFail();

                $user = User::firstOrCreate(
                    ['email' => $item['email']],
                    [
                        'name' => $item['name'],
                        'password' => Hash::make($item['password']),
                        'is_active' => true,
                    ]
                );

                $user->roles()->sync([$role->id]);
            }
        });
    }
}
