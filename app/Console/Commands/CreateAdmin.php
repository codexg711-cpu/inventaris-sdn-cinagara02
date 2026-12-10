<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create administrator account';

    public function handle(): int
    {
        $name = $this->ask('Nama administrator');
        $email = $this->ask('Email administrator');

        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah terdaftar.');
            return self::FAILURE;
        }

        $password = $this->secret('Password administrator');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');
            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->info('Akun administrator berhasil dibuat!');

        return self::SUCCESS;
    }
}