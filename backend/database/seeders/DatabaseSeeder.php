<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Os exemplos ficam de fora de propósito: são criados só quando pedidos.
    public function run(): void
    {
        $this->call(AdminInicialSeeder::class);
    }
}
