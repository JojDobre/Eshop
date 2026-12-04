<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ďalšie jazyky a meny trhu (hlavný jazyk a mena ostávajú v stĺpcoch locale a currency).
        Schema::table('markets', function (Blueprint $table) {
            $table->json('locales')->nullable()->after('locale');
            $table->json('currencies')->nullable()->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('markets', fn (Blueprint $table) => $table->dropColumn(['locales', 'currencies']));
    }
};
