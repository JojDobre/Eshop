<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // História stiahnutých exportov („Naposledy stiahnuté“) – dá sa z nej stiahnuť znova.
        Schema::create('accounting_exports', function (Blueprint $table) {
            $table->id();
            $table->string('format', 32);
            $table->date('from_date');
            $table->date('to_date');
            $table->json('documents');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_exports');
    }
};
