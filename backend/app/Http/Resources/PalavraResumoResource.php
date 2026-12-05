<?php

namespace App\Http\Resources;

use App\Models\PalavraBase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PalavraResumoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(PalavraBase::RESUMO);
    }
}
