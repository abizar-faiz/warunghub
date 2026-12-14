<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'warunghub:create-admin
                            {email? : Email admin}
                            {--name= : Nama admin}';

    protected $description = 'Buat atau perbarui akun admin Warunghub';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Email admin');
        $name = $this->option('name') ?: $this->ask('Nama admin', 'Admin Warunghub');
        $password = $this->secret('Kata sandi (minimal 8 karakter)');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => User::ROLE_ADMIN,
            ],
        );

        $this->info("Akun admin {$user->email} siap digunakan.");

        return self::SUCCESS;
    }
}
