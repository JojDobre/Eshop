<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kedy bola poukážka naposledy poslaná príjemcovi („Poukážka ešte nebola odoslaná“ v detaile).
        Schema::table('gift_vouchers', function (Blueprint $table) {
            $table->timestamp('sent_at')->nullable()->after('recipient_email');
        });
    }

    public function down(): void
    {
        Schema::table('gift_vouchers', fn (Blueprint $table) => $table->dropColumn('sent_at'));
    }
};
