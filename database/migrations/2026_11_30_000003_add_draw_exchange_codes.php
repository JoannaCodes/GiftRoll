<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchanges', function (Blueprint $table): void {
            $table->char('draw_exchange_code_hash', 64)->nullable()->unique();
            $table->text('encrypted_draw_exchange_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exchanges', function (Blueprint $table): void {
            $table->dropUnique(['draw_exchange_code_hash']);
            $table->dropColumn(['draw_exchange_code_hash', 'encrypted_draw_exchange_code']);
        });
    }
};
