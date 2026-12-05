<?php

namespace Database\Seeders;

use App\Models\Usuario;
use App\Rules\SenhaForte;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/** Roda a cada início do container, mas só age se não houver usuário algum. */
class AdminInicialSeeder extends Seeder
{
    public function run(): void
    {
        if (Usuario::query()->exists()) {
            return;
        }

        $nome = env('ADMIN_USER') ?: 'admin';
        $senha = (string) env('ADMIN_PASSWORD');
        Validator::make(['senha' => $senha], ['senha' => ['required', new SenhaForte($nome)]])->validate();

        Usuario::create(['user' => $nome, 'senha' => Hash::make($senha), 'tipo' => Usuario::ADMIN, 'cadastrante' => 0]);
        $this->command?->info("Usuário administrador \"$nome\" criado.");
    }
}
