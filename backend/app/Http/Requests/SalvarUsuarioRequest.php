<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use App\Rules\SenhaForte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarUsuarioRequest extends FormRequest
{
    public function rules(): array
    {
        $nome = is_string($this->input('user')) ? $this->input('user') : '';

        return [
            'user' => ['required', 'string', 'regex:/^[\p{L}\p{N}._@ -]{3,60}$/u'],
            'tipo' => ['required', Rule::in(Usuario::tipos())],
            'senha' => ['required', new SenhaForte($nome)],
        ];
    }
}
