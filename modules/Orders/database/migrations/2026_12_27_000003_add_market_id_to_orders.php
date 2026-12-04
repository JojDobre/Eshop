<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Trh, na ktorom zákazník nakúpil (odkazy v e-mailoch, prehľady).
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('market_id')->nullable()->after('locale')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('market_id'));
    }
};
