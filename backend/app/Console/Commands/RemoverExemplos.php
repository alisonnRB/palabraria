<?php

namespace App\Console\Commands;

use Database\Seeders\ExemplosSeeder;
use Illuminate\Console\Command;

class RemoverExemplos extends Command
{
    protected $signature = 'exemplos:remover';

    protected $description = 'Apaga as contas de exemplo, as palavras delas e as imagens';

    public function handle(ExemplosSeeder $exemplos): int
    {
        $exemplos->remover();
        $this->info('Exemplos removidos.');

        return self::SUCCESS;
    }
}
