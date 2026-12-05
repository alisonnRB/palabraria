<?php

namespace App\Http\Requests;

use App\Models\PalavraBase;
use Illuminate\Foundation\Http\FormRequest;

/** Usada no cadastro (todos os campos) e na alteração (só os enviados). */
class SalvarPalavraRequest extends FormRequest
{
    private const OBRIGATORIOS = ['palavra', 'traducao', 'descricao'];

    public function rules(): array
    {
        $alteracao = $this->route('id') !== null;
        $regras = [];

        foreach (PalavraBase::TEXTOS as $campo) {
            $maximo = match (true) {
                $campo === 'descricao' => 5000,
                str_starts_with($campo, 'expressao') => 2000,
                default => 200,
            };
            $regras[$campo] = [
                ...($alteracao ? ['sometimes'] : []),
                ...(in_array($campo, self::OBRIGATORIOS, true) ? ['required'] : []),
                'string',
                "max:$maximo",
            ];
        }

        // O conteúdo das imagens é conferido pelo serviço Imagens.
        foreach (PalavraBase::IMAGENS as $campo) {
            $regras[$campo] = ['sometimes', 'file', 'max:6144'];
        }

        return $regras;
    }

    /** Apenas os textos validados. */
    public function textos(): array
    {
        return array_intersect_key($this->validated(), array_flip(PalavraBase::TEXTOS));
    }
}
