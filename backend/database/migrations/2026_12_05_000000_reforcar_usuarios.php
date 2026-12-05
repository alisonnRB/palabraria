<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $tabela) {
            $tabela->string('senha', 255)->change();
        });

        if (! Schema::hasIndex('usuarios', ['user'], 'unique')) {
            Schema::table('usuarios', function (Blueprint $tabela) {
                $tabela->unique('user', 'uq_usuarios_user');
            });
        }
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $tabela) {
            $tabela->dropUnique('uq_usuarios_user');
        });
    }
};
