<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PortalUsersSeeder extends Seeder
{
    /** Seed only the four documented portal test accounts and their role links. */
    public function run(): void
    {
        $accounts = [
            ['email' => 'admin@example.com', 'name' => 'System Admin', 'role' => 'super-admin'],
            ['email' => 'test@example.com', 'name' => 'Test Admin', 'role' => 'super-admin'],
            ['email' => 'teacher@example.com', 'name' => 'Demo Teacher', 'role' => 'instructor'],
            ['email' => 'student@example.com', 'name' => 'Demo Student', 'role' => 'student'],
        ];

        foreach ($accounts as $account) {
            [$firstName, $lastName] = explode(' ', $account['name'], 2);
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'first_name_latin' => $firstName,
                    'last_name_latin' => $lastName,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );

            $role = Role::where('slug', $account['role'])->firstOrFail();
            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
