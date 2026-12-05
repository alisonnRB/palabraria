<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** O que palavras publicadas e pendentes têm em comum. */
abstract class PalavraBase extends Model
{
    public const TEXTOS = [
        'palavra', 'traducao', 'descricao', 'classificacao1', 'classificacao2',
        'transcricao', 'expressao1', 'expressao2', 'expressao3', 'expressao4',
    ];

    public const IMAGENS = ['imagem1', 'imagem2', 'imagem3', 'imagem4', 'imagem5', 'imagem6'];

    public const RESUMO = ['id', 'palavra', 'traducao', 'descricao', 'imagem1'];

    public $timestamps = false;

    protected $fillable = [...self::TEXTOS, ...self::IMAGENS, 'cadastrante'];

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cadastrante');
    }

    /** Procura o termo na palavra, na tradução e na descrição. */
    #[Scope]
    protected function busca(Builder $consulta, string $termo): void
    {
        // Os curingas do LIKE digitados pelo usuário são tratados como texto.
        $like = '%'.addcslashes($termo, '%_\\').'%';

        $consulta->where(fn (Builder $q) => $q
            ->where('palavra', 'like', $like)
            ->orWhere('traducao', 'like', $like)
            ->orWhere('descricao', 'like', $like));
    }

    public function nomesDasImagens(): array
    {
        return array_filter($this->only(self::IMAGENS));
    }
}
