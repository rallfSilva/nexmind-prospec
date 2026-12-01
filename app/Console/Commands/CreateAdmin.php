<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'prospec:criar-admin {email} {nome} {--senha= : Se não informar, a senha é perguntada}';

    protected $description = 'Cria ou atualiza um usuário administrador';

    public function handle(): int
    {
        $password = $this->option('senha') ?: $this->secret('Senha (mínimo 10 caracteres)');
        $data = ['email' => $this->argument('email'), 'name' => $this->argument('nome'), 'password' => $password];
        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:10'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        User::updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'password' => $password, 'role' => 'admin', 'active' => true]);
        $this->info("Administrador {$data['email']} pronto.");

        return self::SUCCESS;
    }
}
