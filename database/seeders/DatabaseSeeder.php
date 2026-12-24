<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        // Super Admin account (full access). Set SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD in .env.
        // There is no default password: without one, a random password is generated and shown once.
        $email = config('auth.super_admin.email') ?: 'admin@collectionpro.local';
        $admin = User::where('email', $email)->first();

        if (! $admin) {
            $password = config('auth.super_admin.password');
            if (! $password) {
                $password = Str::password(16);
                $this->command?->warn("Super Admin {$email} created. Password (shown only once): {$password}");
            }
            $admin = User::create(['name' => 'Super Admin', 'email' => $email, 'password' => Hash::make($password)]);
        }

        $admin->syncRoles(['Super Admin']);
    }
}
//admin@example.com
//'ChangeMe@123'