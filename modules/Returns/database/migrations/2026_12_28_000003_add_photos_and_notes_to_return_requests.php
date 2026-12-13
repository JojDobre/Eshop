<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fotky od zákazníka (cesty na súkromnom disku) pri reklamácii.
        Schema::table('return_requests', function (Blueprint $table) {
            $table->json('photos')->nullable()->after('reason');
        });

        // Priebeh: interné poznámky obchodu k žiadosti (riadky s časom a autorom).
        Schema::create('return_request_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // Doterajšia jediná interná poznámka sa stane prvým riadkom priebehu.
        DB::table('return_requests')->whereNotNull('admin_note')->where('admin_note', '!=', '')->orderBy('id')
            ->each(function (object $request): void {
                DB::table('return_request_notes')->insert([
                    'return_request_id' => $request->id,
                    'body' => $request->admin_note,
                    'created_at' => $request->updated_at,
                    'updated_at' => $request->updated_at,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_request_notes');
        Schema::table('return_requests', fn (Blueprint $table) => $table->dropColumn('photos'));
    }
};
