<?php

namespace App\Http\Controllers;

use App\Http\Resources\PalavraResumoResource;
use App\Models\PalavraBase;
use Illuminate\Http\Request;

abstract class Controller
{
    private const PAGINA = 12;

    protected function ok(): array
    {
        return ['ok' => true];
    }

    /**
     * Busca paginada, comum ao dicionário e à moderação.
     *
     * @param class-string<PalavraBase> $modelo
     */
    protected function buscarPalavras(Request $request, string $modelo): array
    {
        $termo = $request->query('busca');
        $termo = is_string($termo) ? mb_substr($termo, 0, 100) : '';

        $palavras = $modelo::query()
            ->busca($termo)
            ->orderBy('palavra')->orderBy('id')
            ->offset(max(0, $request->integer('inicio')))
            ->limit(self::PAGINA + 1) // um a mais para saber se há próxima página
            ->get(PalavraBase::RESUMO);

        return [
            'itens' => PalavraResumoResource::collection($palavras->take(self::PAGINA)),
            'temMais' => $palavras->count() > self::PAGINA,
        ];
    }
}
