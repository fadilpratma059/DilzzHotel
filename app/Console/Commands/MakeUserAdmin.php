<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\User;

#[Signature('app:make-admin {email : Email akun pengguna yang sudah terdaftar}')]
#[Description('Jadikan akun pengguna yang sudah terdaftar sebagai admin')]
class MakeUserAdmin extends Command
{
    public function handle(): int
    {
        $email = trim($this->argument('email'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error('Akun tidak ditemukan. Daftarkan akun tersebut terlebih dahulu.');

            return self::FAILURE;
        }

        if ($user->role === 'admin') {
            $this->info('Akun tersebut sudah memiliki akses admin.');

            return self::SUCCESS;
        }

        $user->forceFill(['role' => 'admin'])->save();

        $this->info('Akses admin berhasil diberikan.');

        return self::SUCCESS;
    }
}
