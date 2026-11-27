<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('expense_date')->index();
            $t->string('name');
            $t->decimal('amount', 12, 2);
            $t->text('notes')->nullable();
            $t->string('reference_no')->nullable();
            $t->timestamps();
        });

        Schema::create('fix_expenses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('amount', 12, 2);
            $t->text('notes')->nullable();
            $t->string('frequency');
            $t->timestamps();
            $t->softDeletes();
        });

        DB::statement("ALTER TABLE fix_expenses ADD CONSTRAINT fix_expenses_frequency_check CHECK (frequency IN ('weekly','bi_weekly','monthly','quarterly','yearly'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('fix_expenses');
        Schema::dropIfExists('expenses');
    }
};
