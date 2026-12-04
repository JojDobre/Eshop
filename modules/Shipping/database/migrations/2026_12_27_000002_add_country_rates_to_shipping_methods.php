<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ceny dopravy podľa krajiny doručenia: [{countries, currency, price, free_from}].
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->json('country_rates')->nullable()->after('weight_rates');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_methods', fn (Blueprint $table) => $table->dropColumn('country_rates'));
    }
};
