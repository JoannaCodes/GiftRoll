<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_participants', function (Blueprint $table) {
            $table->json('wishes')->nullable();
            $table->char('legacy_return_code_hash', 64)->nullable()->unique();
        });

        DB::table('exchange_participants')->whereNull('encrypted_return_code')
            ->chunkById(200, function ($participants): void {
                foreach ($participants as $participant) {
                    $code = Str::upper(Str::random(16));

                    DB::table('exchange_participants')->where('id', $participant->id)->update([
                        'legacy_return_code_hash' => $participant->return_code_hash,
                        'return_code_hash' => hash('sha256', $code),
                        'encrypted_return_code' => Crypt::encryptString($code),
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('exchange_participants')->whereNotNull('legacy_return_code_hash')
            ->update(['return_code_hash' => DB::raw('legacy_return_code_hash'), 'encrypted_return_code' => null]);

        Schema::table('exchange_participants', function (Blueprint $table) {
            $table->dropUnique(['legacy_return_code_hash']);
            $table->dropColumn(['wishes', 'legacy_return_code_hash']);
        });
    }
};
