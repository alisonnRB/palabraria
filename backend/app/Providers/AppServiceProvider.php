<?php

namespace App\Providers;

use App\Models\Usuario;
use App\Policies\UsuarioPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        JsonResource::withoutWrapping();
        Model::preventSilentlyDiscardingAttributes();

        Gate::policy(Usuario::class, UsuarioPolicy::class);
        Gate::define('moderar', fn (Usuario $usuario) => $usuario->modera());
    }
}
