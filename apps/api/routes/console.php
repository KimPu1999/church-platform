<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;

Artisan::command('church:about', function () {
    $this->info('Church Management Platform API');
})->purpose('Show the church API identity');

Artisan::command('church:create-admin', function () {
    $name = trim($this->ask('Administrator name'));
    $email = strtolower(trim($this->ask('Administrator email')));
    $password = $this->secret('Administrator password');
    $confirmation = $this->secret('Confirm password');
    $churchName = trim($this->ask('Church name'));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
        $this->error('Name/email is invalid or the email is already registered.');
        return 1;
    }
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 12 || $password !== $confirmation || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $this->error('Password must be 8-12 characters and include upper, lower and numeric characters.');
        return 1;
    }
    if ($churchName === '') {
        $this->error('Church name is required.');
        return 1;
    }

    $user = DB::transaction(function () use ($name, $email, $password, $churchName) {
        $church = DB::table('churches')->whereRaw('LOWER(name) = ?', [strtolower($churchName)])->first();
        $churchId = $church?->id ?? DB::table('churches')->insertGetId(['name' => $churchName, 'code' => 'CH-'.strtoupper(bin2hex(random_bytes(4))), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'role' => 'super_admin', 'auth_role' => 'super_admin', 'account_status' => 'active', 'email_verified_at' => now(), 'church_id' => $churchId]);
        $user->roles()->sync([Role::firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin'])->id]);
        return $user;
    });
    $this->info("Administrator {$user->email} created for {$churchName}.");
    return 0;
})->purpose('Create the first authorized church administrator without hardcoded credentials');
