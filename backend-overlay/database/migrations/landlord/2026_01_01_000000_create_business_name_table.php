<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_name', function (Blueprint $t) {
            $t->id();
            $t->string('business_name');
            $t->string('slug')->unique();
            $t->string('logo')->nullable();
            $t->string('conn_name')->unique();
            $t->string('icon')->nullable();
            $t->string('background_image')->nullable();
            $t->string('host_name')->nullable();
            $t->string('org_key')->unique();
            $t->softDeletes();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_name');
    }
};
