<?php

namespace App\Http\Requests;

use App\Rules\SenhaForte;
use Illuminate\Foundation\Http\FormRequest;

class TrocarSenhaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'atual' => ['required', 'string', 'max:512'],
            'nova' => ['required', 'string', 'different:atual', new SenhaForte($this->user()->user)],
        ];
    }
}
