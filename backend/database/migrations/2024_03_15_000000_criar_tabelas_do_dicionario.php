<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mesmo formato do projeto original: se o dump antigo já foi importado, as tabelas são mantidas.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $tabela) {
                $tabela->collation('utf8mb4_general_ci');
                $tabela->integer('id', true);
                $tabela->string('user', 200);
                $tabela->string('senha', 255);
                $tabela->string('tipo', 100)->default('instituicao');
                $tabela->integer('cadastrante')->default(0);
            });
        }

        foreach (['palavras', 'palavras_mod'] as $nome) {
            if (Schema::hasTable($nome)) {
                continue;
            }

            Schema::create($nome, function (Blueprint $tabela) {
                $tabela->collation('utf8mb4_general_ci');
                $tabela->integer('id', true);
                $tabela->string('palavra', 200);
                $tabela->string('traducao', 200);
                $tabela->text('descricao');
                foreach (range(1, 6) as $i) {
                    $tabela->string("imagem$i", 200)->nullable();
                }
                $tabela->string('classificacao1', 200);
                $tabela->string('classificacao2', 200)->nullable();
                $tabela->string('transcricao', 200)->nullable();
                foreach (range(1, 4) as $i) {
                    $tabela->string("expressao$i", 2000)->nullable();
                }
                $tabela->integer('cadastrante');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('palavras_mod');
        Schema::dropIfExists('palavras');
        Schema::dropIfExists('usuarios');
    }
};
