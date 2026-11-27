<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantManager
{
    private static ?Tenant $current = null;

    public static function current(): ?Tenant
    {
        return self::$current;
    }

    /** Point the default DB connection at the tenant's isolated database. */
    public function activate(Tenant $tenant): void
    {
        $name = $tenant->conn_name;

        config(["database.connections.{$name}" => array_merge(
            config('database.connections.landlord'),
            ['database' => $name],
        )]);

        DB::purge($name);
        DB::setDefaultConnection($name);
        self::$current = $tenant;
    }

    /** Create the physical database for a tenant. */
    public function createDatabase(string $dbName): void
    {
        if (! preg_match('/^[a-z0-9_]{1,50}$/', $dbName)) {
            throw new \InvalidArgumentException('Invalid database name.');
        }

        $exists = DB::connection('landlord')
            ->selectOne('select 1 as e from pg_database where datname = ?', [$dbName]);

        if (! $exists) {
            DB::connection('landlord')->statement("CREATE DATABASE \"{$dbName}\"");
        }
    }
}
