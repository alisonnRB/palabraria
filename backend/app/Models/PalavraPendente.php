<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/** Contribuição aguardando a moderação. */
class PalavraPendente extends PalavraBase
{
    protected $table = 'palavras_mod';

    /** Move a palavra para o dicionário. */
    public static function aprovar(int $id): Palavra
    {
        return DB::transaction(function () use ($id) {
            $pendente = static::query()->lockForUpdate()->findOrFail($id);
            $palavra = Palavra::create($pendente->only((new Palavra)->getFillable()));
            $pendente->delete();

            return $palavra;
        });
    }
}
