<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('admin:reset-password {email? : Email akun admin yang akan direset} {--password= : Kata sandi baru minimal 8 karakter}')]
#[Description('Reset kata sandi akun admin panel secara aman')]
class ResetAdminPassword extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->argument('email') ?? '')));

        if ($email === '') {
            $email = strtolower(trim((string) $this->ask('Email admin yang akan direset')));
        }

        $admin = User::query()
            ->where('email', $email)
            ->where('is_admin', true)
            ->first();

        if (! $admin) {
            $this->error('Akun admin dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $password = $this->option('password');
        $generated = false;

        if ($password === null) {
            $answer = $this->secret('Kata sandi baru (minimal 8 karakter, kosongkan untuk dibuatkan otomatis)');
            $password = is_string($answer) ? $answer : '';
        }

        $password = (string) $password;

        if ($password === '') {
            $password = Str::password(16, true, true, false);
            $generated = true;
        }

        if (strlen($password) < 8) {
            $this->error('Kata sandi baru minimal 8 karakter.');

            return self::FAILURE;
        }

        if (! $this->confirm('Reset kata sandi untuk '.$admin->email.'?', false)) {
            $this->warn('Reset kata sandi dibatalkan.');

            return self::SUCCESS;
        }

        $admin->password = $password;
        $admin->save();

        $this->info('Kata sandi admin '.$admin->email.' berhasil direset.');

        if ($generated) {
            $this->line('Kata sandi baru: '.$password);
            $this->warn('Simpan kata sandi ini sekarang; nilai ini tidak ditampilkan lagi.');
        }

        return self::SUCCESS;
    }
}
