<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('onboarding_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->timestamp('d0_sent_at')->nullable();
            $table->timestamp('d3_sent_at')->nullable();
            $table->timestamp('d7_sent_at')->nullable();
            $table->timestamps();

            // Re-emitir emails por cada nueva licencia del mismo usuario.
            $table->unique(['user_id', 'license_id']);
            $table->index('d3_sent_at');
            $table->index('d7_sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_progress');
    }
};