<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantCreate extends Command
{
    protected $signature = 'tenant:create
        {name : Business name}
        {--slug= : URL slug (default: from name)}
        {--logo=} {--icon=} {--background=} {--host=}
        {--admin-email=admin@example.com} {--admin-username=admin} {--admin-password=}';

    protected $description = 'Provision a new tenant: registry row, isolated database, migrations, first admin.';

    public function handle(TenantManager $tenants): int
    {
        $name = $this->argument('name');
        $slug = Str::slug($this->option('slug') ?: $name);
        $conn = 'tenant_'.substr(str_replace('-', '_', $slug), 0, 40);

        if (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $this->error("Slug '{$slug}' already exists.");
            return self::FAILURE;
        }

        $tenants->createDatabase($conn);

        $tenant = Tenant::create([
            'business_name' => $name, 'slug' => $slug, 'conn_name' => $conn,
            'logo' => $this->option('logo'), 'icon' => $this->option('icon'),
            'background_image' => $this->option('background'), 'host_name' => $this->option('host'),
        ]);

        $this->migrate($tenants, $tenant);

        $password = $this->option('admin-password') ?: Str::password(14, symbols: false);
        $tenants->activate($tenant);
        User::create([
            'first_name' => 'Admin', 'last_name' => $name,
            'username' => $this->option('admin-username'),
            'email' => $this->option('admin-email'),
            'password' => $password,
        ]);

        $this->info("Tenant '{$name}' ready (slug: {$slug}, database: {$conn}).");
        $this->line("Admin login: {$this->option('admin-username')} / {$password}");

        return self::SUCCESS;
    }

    private function migrate(TenantManager $tenants, Tenant $tenant): void
    {
        $tenants->activate($tenant);
        Artisan::call('migrate', [
            '--database' => $tenant->conn_name,
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);
    }
}
