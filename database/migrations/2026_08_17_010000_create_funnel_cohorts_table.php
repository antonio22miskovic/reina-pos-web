<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('funnel_cohorts', function (Blueprint $table) {
            $table->id();
            $table->string('cohort_week', 10)->unique(); // Y-m-d (lunes)
            $table->unsignedInteger('registered_count')->default(0);
            $table->unsignedInteger('trialed_count')->default(0);
            $table->unsignedInteger('paid_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funnel_cohorts');
    }
};