<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $t) {
            $t->timestamp('approved_at')->nullable();
        });

        // Existing reservations were already accepted, so treat them as approved.
        DB::statement("UPDATE reservations SET approved_at = created_at WHERE status <> 'pending'");

        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_status_check');
        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_status_check CHECK (status IN ('pending','on-going','completed','cancelled','no_show'))");
        DB::statement("ALTER TABLE reservations ALTER COLUMN status SET DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("UPDATE reservations SET status = 'on-going' WHERE status = 'pending'");
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_status_check');
        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_status_check CHECK (status IN ('on-going','completed','cancelled','no_show'))");
        DB::statement("ALTER TABLE reservations ALTER COLUMN status SET DEFAULT 'on-going'");

        Schema::table('reservations', function (Blueprint $t) {
            $t->dropColumn('approved_at');
        });
    }
};