<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    public const ADMIN = 'admin';
    public const MODERADOR = 'moderador';
    public const INSTITUICAO = 'instituicao';

    /** Quanto menor o número, mais permissões. */
    private const NIVEIS = [self::ADMIN => 1, self::MODERADOR => 2, self::INSTITUICAO => 3];

    protected $table = 'usuarios';

    public $timestamps = false;

    protected $authPasswordName = 'senha';

    protected $rememberTokenName = '';

    protected $fillable = ['user', 'senha', 'tipo', 'cadastrante'];

    protected $hidden = ['senha'];

    public static function tipos(): array
    {
        return array_keys(self::NIVEIS);
    }

    public function nivel(): int
    {
        return self::NIVEIS[$this->tipo] ?? self::NIVEIS[self::INSTITUICAO];
    }

    public function modera(): bool
    {
        return in_array($this->tipo, [self::ADMIN, self::MODERADOR], true);
    }

    public function palavras(): HasMany
    {
        return $this->hasMany(Palavra::class, 'cadastrante');
    }

    public function palavrasPendentes(): HasMany
    {
        return $this->hasMany(PalavraPendente::class, 'cadastrante');
    }

    public function sessoes(): HasMany
    {
        return $this->hasMany(Sessao::class, 'user_id');
    }
}
