<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;

/** Public "Select Business" data. Hidden attributes keep conn_name/org_key private. */
class TenantController extends Controller
{
    public function index()
    {
        return Tenant::orderBy('business_name')
            ->get(['id', 'business_name', 'slug', 'logo', 'icon', 'background_image', 'host_name']);
    }

    public function show(string $slug)
    {
        return Tenant::where('slug', $slug)
            ->firstOrFail(['id', 'business_name', 'slug', 'logo', 'icon', 'background_image', 'host_name']);
    }
}
