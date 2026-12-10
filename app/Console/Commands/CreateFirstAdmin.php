<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateFirstAdmin extends Command
{
    protected $signature = 'app:make-admin';

    protected $description = 'Buat akun Admin pertama Inventaris SDN Cinagara 02';

    private const CREATION_LOCK = 'inventaris_sdn_cinagara02:first_admin_creation';

    public function handle(): int
    {
        $userCount = User::query()->count();
        $this->info("Jumlah akun pengguna saat ini: {$userCount}");

        if (User::query()->where('role', 'admin')->exists()) {
            $this->error('Akun Admin sudah tersedia. Tidak ada akun yang dibuat atau diubah.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama lengkap'));
        $nameValidator = Validator::make(['name' => $name], [
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
        ]);

        if ($nameValidator->fails()) {
            $this->error($nameValidator->errors()->first('name'));

            return self::FAILURE;
        }

        $email = trim((string) $this->ask('Email'));
        $emailValidator = Validator::make(['email' => $email], [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email tersebut sudah digunakan. Tidak ada akun yang dibuat.',
        ]);

        if ($emailValidator->fails()) {
            $this->error($emailValidator->errors()->first('email'));

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimal 8 karakter)');
        $passwordConfirmation = (string) $this->secret('Konfirmasi password');

        $passwordValidator = Validator::make([
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'password' => ['required', 'string', 'min:8', 'same:password_confirmation'],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.same' => 'Konfirmasi password tidak sama.',
        ]);

        if ($passwordValidator->fails()) {
            $this->error($passwordValidator->errors()->first('password'));

            return self::FAILURE;
        }

        $lock = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::CREATION_LOCK]);

        if ((int) ($lock->acquired ?? 0) !== 1) {
            $this->error('Tidak dapat mengunci proses pembuatan Admin. Silakan coba kembali.');

            return self::FAILURE;
        }

        try {
            if (User::query()->where('role', 'admin')->exists()) {
                $this->error('Akun Admin sudah dibuat oleh proses lain. Tidak ada akun yang dibuat atau diubah.');

                return self::FAILURE;
            }

            if (User::query()->where('email', $email)->exists()) {
                $this->error('Email tersebut sudah digunakan. Tidak ada akun yang dibuat.');

                return self::FAILURE;
            }

            User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'admin',
            ]);

            $this->info('Akun Admin berhasil dibuat. Password tidak ditampilkan.');

            return self::SUCCESS;
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [self::CREATION_LOCK]);
        }
    }
}
