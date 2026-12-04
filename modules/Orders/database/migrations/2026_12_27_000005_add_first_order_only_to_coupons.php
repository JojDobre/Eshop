<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kupón iba na prvý nákup (e-mail bez predchádzajúcej objednávky).
        Schema::table('coupons', function (Blueprint $table) {
            $table->boolean('first_order_only')->default(false)->after('usage_limit');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn('first_order_only'));
    }
};
