<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name');
            $t->string('username')->unique();
            $t->string('email')->unique();
            $t->string('password');
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('rates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('rates', 12, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
        Schema::dropIfExists('users');
    }
};
