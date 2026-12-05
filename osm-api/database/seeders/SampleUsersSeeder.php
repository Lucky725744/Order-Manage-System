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
                'email' => 'admin@oms.local',
                'password' => 'Password@123',
            ],
            [
                'role_slug' => 'manager',
                'name' => 'Operations Manager',
                'email' => 'manager@oms.local',
                'password' => 'Password@123',
            ],
            [
                'role_slug' => 'staff',
                'name' => 'Order Staff',
                'email' => 'staff@oms.local',
                'password' => 'Password@123',
            ],
        ];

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