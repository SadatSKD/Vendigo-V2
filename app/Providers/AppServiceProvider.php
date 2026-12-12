<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ->links() / {{ $paginator }} use the Vendigo-styled pagination everywhere.
        Paginator::defaultView('vendor.pagination.vendigo');
        Paginator::defaultSimpleView('vendor.pagination.vendigo');
    }
}
