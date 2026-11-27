<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name');
            $t->string('email');
            $t->foreignId('rate_id')->constrained('rates');
            $t->dateTime('datetime_of_check_in')->index();
            $t->dateTime('datetime_of_check_out');
            $t->unsignedTinyInteger('number_of_pax');
            $t->unsignedInteger('pool_access_count')->nullable();
            $t->unsignedInteger('parking_count')->nullable();
            $t->string('payment_type_made');
            $t->decimal('total_amount_paid', 12, 2)->default(0);
            $t->string('facebook_link')->nullable();
            $t->string('contact_number');
            $t->boolean('with_surprise_package')->default(false);
            $t->boolean('is_sd_paid')->default(false);
            $t->boolean('is_gaf_complete')->default(false);
            $t->boolean('is_passcode_complete')->default(false);
            $t->string('status')->default('on-going')->index();
            $t->softDeletes();
            $t->timestamps();
        });

        // Enum-style constraints (portable across Laravel versions, explicit in PostgreSQL).
        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_pax_check CHECK (number_of_pax IN (1,2,3,4))");
        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_status_check CHECK (status IN ('on-going','completed','cancelled','no_show'))");
        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_payment_check CHECK (payment_type_made IN ('downpayment','downpayment + security_deposit'))");

        Schema::create('reservation_guests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $t->string('guest_name');
        });

        Schema::create('parking', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $t->string('driver_name');
            $t->string('vehicle_model');
            $t->string('plate_number');
            $t->string('color');
            $t->string('cp_number');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('addons_income', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->decimal('amount', 12, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addons_income');
        Schema::dropIfExists('parking');
        Schema::dropIfExists('reservation_guests');
        Schema::dropIfExists('reservations');
    }
};
