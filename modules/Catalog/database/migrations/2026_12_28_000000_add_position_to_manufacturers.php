<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Poradie výrobcov v obchode (mení sa potiahnutím v administrácii).
        Schema::table('manufacturers', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('safety_info');
        });

        // Doterajšie poradie podľa názvu.
        foreach (DB::table('manufacturers')->orderBy('name')->pluck('id') as $index => $id) {
            DB::table('manufacturers')->where('id', $id)->update(['position' => $index + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('manufacturers', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
