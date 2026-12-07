<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->date('income_date')->index();
            $table->string('name');                       // e.g. Pool Tickets, Mini Pantry, Extended Hours, Parking
            $table->decimal('amount', 12, 2);
            $table->text('notes')->nullable();            // guest name, remarks, account
            $table->string('reference_no')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};