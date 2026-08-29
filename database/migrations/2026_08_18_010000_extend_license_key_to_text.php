<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Las licencias ahora son JWT RS256 (~700 chars); la columna varchar(255) no entra.
        Schema::table('licenses', function (Blueprint $table) {
            $table->text('key')->change();
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('key', 255)->change();
        });
    }
};