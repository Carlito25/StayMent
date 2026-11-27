<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class TenantMigrate extends Command
{
    protected $signature = 'tenant:migrate {--slug= : Only this tenant}';
    protected $description = 'Run pending tenant migrations on every tenant database.';

    public function handle(TenantManager $tenants): int
    {
        $query = Tenant::query();
        if ($slug = $this->option('slug')) {
            $query->where('slug', $slug);
        }

        foreach ($query->get() as $tenant) {
            $tenants->activate($tenant);
            $this->line("Migrating {$tenant->slug}…");
            Artisan::call('migrate', [
                '--database' => $tenant->conn_name,
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ], $this->output);
        }

        return self::SUCCESS;
    }
}
