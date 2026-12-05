<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalvarUsuarioRequest;
use App\Http\Resources\PalavraResumoResource;
use App\Http\Resources\UsuarioResource;
use App\Models\PalavraBase;
use App\Models\Usuario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UsuarioResource::collection(Usuario::orderBy('user')->get());
    }

    public function show(Request $request, int $usuario): array
    {
        // Quem não modera só consulta a própria conta, sem descobrir quais outras existem.
        abort_unless($request->user()->modera() || $request->user()->id === $usuario, 403, 'Você não tem permissão para isso.');

        $conta = Usuario::findOrFail($usuario);

        return [
            'usuario' => new UsuarioResource($conta),
            'aprovadas' => PalavraResumoResource::collection($conta->palavras()->orderBy('palavra')->get(PalavraBase::RESUMO)),
            'pendentes' => PalavraResumoResource::collection($conta->palavrasPendentes()->orderBy('palavra')->get(PalavraBase::RESUMO)),
        ];
    }

    public function store(SalvarUsuarioRequest $request): array
    {
        $dados = $request->validated();
        Gate::authorize('create', [Usuario::class, $dados['tipo']]);

        try {
            Usuario::create([
                'user' => $dados['user'],
                'senha' => Hash::make($dados['senha']),
                'tipo' => $dados['tipo'],
                'cadastrante' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Esse usuário já existe.');
        }

        return $this->ok();
    }

    public function destroy(int $usuario): array
    {
        $conta = Usuario::findOrFail($usuario);
        Gate::authorize('delete', $conta);

        $conta->sessoes()->delete();
        $conta->delete();

        return $this->ok();
    }
}
