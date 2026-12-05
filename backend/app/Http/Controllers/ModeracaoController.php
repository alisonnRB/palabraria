<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalvarPalavraRequest;
use App\Http\Resources\PalavraResource;
use App\Models\Palavra;
use App\Models\PalavraBase;
use App\Models\PalavraPendente;
use App\Services\Imagens;
use Illuminate\Http\Request;
use Throwable;

class ModeracaoController extends Controller
{
    public function __construct(private readonly Imagens $imagens) {}

    public function index(Request $request, string $fila): array
    {
        return $this->buscarPalavras($request, $this->modelo($fila));
    }

    public function show(string $fila, int $id): PalavraResource
    {
        return new PalavraResource($this->encontrar($fila, $id));
    }

    public function update(SalvarPalavraRequest $request, string $fila, int $id): array
    {
        $palavra = $this->encontrar($fila, $id);
        $antigas = $palavra->only(PalavraBase::IMAGENS);
        $enviadas = $this->imagens->salvarEnviadas($request);

        try {
            $palavra->update([...$request->textos(), ...$enviadas]);
        } catch (Throwable $e) {
            $this->imagens->apagar($enviadas);
            throw $e;
        }

        $this->imagens->apagar(array_intersect_key($antigas, $enviadas));

        return $this->ok();
    }

    public function aprovar(int $id): array
    {
        return ['id' => PalavraPendente::aprovar($id)->id];
    }

    public function destroy(string $fila, int $id): array
    {
        $palavra = $this->encontrar($fila, $id);
        $nomes = $palavra->nomesDasImagens();
        $palavra->delete();
        $this->imagens->apagar($nomes);

        return $this->ok();
    }

    /** @return class-string<PalavraBase> */
    private function modelo(string $fila): string
    {
        return $fila === 'pendentes' ? PalavraPendente::class : Palavra::class;
    }

    private function encontrar(string $fila, int $id): PalavraBase
    {
        return $this->modelo($fila)::findOrFail($id);
    }
}
