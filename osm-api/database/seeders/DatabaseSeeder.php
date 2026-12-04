<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AccessControlSeeder::class);

        $adminConfig = config('seeders.admin_user');

        DB::transaction(function () use ($adminConfig) {
            $user = User::updateOrCreate(
                ['email' => $adminConfig['email']],
                [
                    'name' => $adminConfig['name'],
                    'password' => $adminConfig['password'],
                    'is_active' => true,
                ],
            );
            $adminRole = Role::where('slug', $adminConfig['role_slug'])->firstOrFail();
            $user->roles()->sync([$adminRole->id]);
        });
    }
}
