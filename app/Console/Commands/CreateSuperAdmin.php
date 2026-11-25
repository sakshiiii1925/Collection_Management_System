<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    protected $signature = 'cms:create-super-admin';
    protected $description = 'Create the first Super Admin account securely';

    public function handle(): int
    {
        if (User::role('Super Admin')->exists()) {
            $this->error('A Super Admin account already exists.');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Super Admin name'));
        $email = strtolower(trim((string) $this->ask('Super Admin email')));
        $password = (string) $this->secret('Password (minimum 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || $password !== $confirmation) {
            $this->error('Invalid details. Enter a valid name/email and matching password of at least 12 characters.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('This email already belongs to a user.');
            return self::FAILURE;
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true]);
        $user->assignRole($role);

        $this->info('Super Admin account created successfully. Sign in using the supplied email and password.');
        return self::SUCCESS;
    }
}
