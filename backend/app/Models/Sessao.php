<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Linha da tabela de sessões do Laravel; usada para derrubar acessos. */
class Sessao extends Model
{
    protected $table = 'sessions';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;
}
