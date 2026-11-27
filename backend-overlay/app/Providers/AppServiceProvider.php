<?php

namespace App\Providers;

use App\Http\Middleware\ResolveTenant;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['database.connections.landlord' => config('database.connections.pgsql')]);
    }

    public function boot(): void
    {
        // Resolve the tenant before auth middleware runs (Sanctum tokens live in tenant DBs).
        app(Kernel::class)->prependToMiddlewarePriority(ResolveTenant::class);
    }
}