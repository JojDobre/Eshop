<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vlastná cena produktu alebo variantu na trhu (v mene trhu).
        Schema::create('market_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('compare_at_amount')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'market_id']);
        });

        // Produkty, ktoré sa na trhu nepredávajú.
        Schema::create('market_hidden_products', function (Blueprint $table) {
            $table->foreignId('market_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['market_id', 'product_id']);
        });

        // História cien na trhu (najnižšia cena za 30 dní podľa smernice Omnibus).
        Schema::table('product_price_history', function (Blueprint $table) {
            $table->foreignId('market_id')->nullable()->after('currency')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_price_history', function (Blueprint $table) {
            $table->dropConstrainedForeignId('market_id');
        });
        Schema::dropIfExists('market_hidden_products');
        Schema::dropIfExists('market_prices');
    }
};
