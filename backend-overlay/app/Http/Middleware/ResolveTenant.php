<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;

/**
 * Resolves the tenant from the X-Tenant header (the business slug) and switches
 * the default DB connection. Must run BEFORE auth:sanctum, because Sanctum's
 * personal_access_tokens and `users` live in the tenant database.
 */
class ResolveTenant
{
    public function __construct(private TenantManager $tenants) {}

    public function handle(Request $request, Closure $next)
    {
        $slug = $request->header('X-Tenant');
        $tenant = $slug ? Tenant::where('slug', $slug)->first() : null;

        abort_unless($tenant, 404, 'Unknown business.');

        $this->tenants->activate($tenant);

        return $next($request);
    }
}
