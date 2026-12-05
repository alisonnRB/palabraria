<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $tabela) {
            $tabela->string('id')->primary();
            $tabela->integer('user_id')->nullable()->index();
            $tabela->string('ip_address', 45)->nullable();
            $tabela->text('user_agent')->nullable();
            $tabela->longText('payload');
            $tabela->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $tabela) {
            $tabela->string('key')->primary();
            $tabela->mediumText('value');
            $tabela->bigInteger('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $tabela) {
            $tabela->string('key')->primary();
            $tabela->string('owner');
            $tabela->bigInteger('expiration')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
    }
};
