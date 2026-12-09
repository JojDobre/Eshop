<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preklady názvu a otváracích hodín vlastných výdajných miest: {pole: {jazyk: text}}.
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('opening_hours');
        });
    }

    public function down(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropColumn('translations');
        });
    }
};
