<?php

namespace App\Providers;

use App\Models\Transacao;
use App\Observers\TransacaoObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Transacao::observe(TransacaoObserver::class);
    }
}
