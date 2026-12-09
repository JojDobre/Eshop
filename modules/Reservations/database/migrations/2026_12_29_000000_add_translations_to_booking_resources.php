<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preklady názvu zamestnanca alebo miestnosti (napr. „Veľká sála“): {pole: {jazyk: text}}.
        Schema::table('booking_resources', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('booking_resources', function (Blueprint $table) {
            $table->dropColumn('translations');
        });
    }
};
