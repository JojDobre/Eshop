<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Počet návštev obchodu po dňoch (jedna návšteva = jedna relácia za deň, bez osobných údajov).
    public function up(): void
    {
        Schema::create('storefront_visits', function (Blueprint $table): void {
            $table->date('day')->primary();
            $table->unsignedInteger('visits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_visits');
    }
};
