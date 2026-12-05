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

/** Dicionário público e envio de contribuições. */
class PalavraController extends Controller
{
    public function index(Request $request): array
    {
        return $this->buscarPalavras($request, Palavra::class);
    }

    public function show(int $id): PalavraResource
    {
        return new PalavraResource(Palavra::findOrFail($id));
    }

    public function existe(Request $request): array
    {
        $palavra = $request->validate(['palavra' => ['required', 'string', 'max:200']])['palavra'];

        return [
            'existe' => Palavra::where('palavra', $palavra)->exists()
                || PalavraPendente::where('palavra', $palavra)->exists(),
        ];
    }

    public function store(SalvarPalavraRequest $request, Imagens $imagens): array
    {
        // Contribuições de alunos (instituição) passam pela moderação.
        $publica = $request->user()->modera();
        $modelo = $publica ? Palavra::class : PalavraPendente::class;

        $textos = array_merge(array_fill_keys(PalavraBase::TEXTOS, ''), $request->textos());
        $enviadas = $imagens->salvarEnviadas($request);

        try {
            $palavra = $modelo::create([...$textos, ...$enviadas, 'cadastrante' => $request->user()->id]);
        } catch (Throwable $e) {
            $imagens->apagar($enviadas);
            throw $e;
        }

        return ['id' => $palavra->id, 'fila' => $publica ? 'publicadas' : 'pendentes'];
    }
}
