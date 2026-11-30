<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_participants', function (Blueprint $table) {
            $table->renameColumn('backup_code_hash', 'return_code_hash');
            $table->text('encrypted_return_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exchange_participants', function (Blueprint $table) {
            $table->dropColumn('encrypted_return_code');
            $table->renameColumn('return_code_hash', 'backup_code_hash');
        });
    }
};
