<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Trhy: každý trh má vlastné krajiny, jazyk, menu, adresu (predponu) a ceny.
        Schema::create('markets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Predpona v adrese (/de/…); hlavný trh predponu nemá.
            $table->string('url_code', 5)->nullable()->unique();
            $table->string('locale', 8);
            $table->char('currency', 3);
            $table->json('countries')->nullable();
            // Úprava cien oproti bežnej cene v percentách (napr. +15 pre drahší trh).
            $table->decimal('price_adjustment', 6, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('markets');
    }
};
