<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchanges', function (Blueprint $table) {
            $table->char('shared_code_hash', 64)->nullable()->unique();
            $table->text('encrypted_shared_code')->nullable();
            $table->char('creator_access_code_hash', 64)->nullable()->unique();
            $table->text('encrypted_invite_token')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exchanges', function (Blueprint $table) {
            $table->dropUnique(['shared_code_hash']);
            $table->dropUnique(['creator_access_code_hash']);
            $table->dropColumn([
                'shared_code_hash',
                'encrypted_shared_code',
                'creator_access_code_hash',
                'encrypted_invite_token',
            ]);
        });
    }
};
