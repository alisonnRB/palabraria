<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user' => ['required', 'string', 'max:200'],
            'senha' => ['required', 'string', 'max:512'],
        ];
    }
}
