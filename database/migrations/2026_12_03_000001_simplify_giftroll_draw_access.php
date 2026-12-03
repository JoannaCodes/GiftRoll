<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('exchanges')->exists() || DB::table('exchange_participants')->exists()) {
            throw new RuntimeException('Back up and reset the GiftRoll exchange tables before applying this migration.');
        }

        Schema::table('exchanges', function (Blueprint $table): void {
            $table->dropUnique(['shared_code_hash']);
            $table->dropUnique(['draw_exchange_code_hash']);
        });
        Schema::table('exchanges', function (Blueprint $table): void {
            $table->dropColumn(['shared_code_hash', 'encrypted_shared_code', 'draw_exchange_code_hash', 'encrypted_draw_exchange_code']);
        });

        Schema::table('exchange_participants', function (Blueprint $table): void {
            $table->dropUnique(['legacy_return_code_hash']);
            $table->dropUnique(['reveal_token_hash']);
        });
        Schema::table('exchange_participants', function (Blueprint $table): void {
            $table->dropColumn(['legacy_return_code_hash', 'reveal_token_hash']);
            $table->unique(['exchange_id', 'id'], 'giftroll_participant_exchange_id_unique');
            $table->unique(['exchange_id', 'recipient_id'], 'giftroll_recipient_once');
        });
        Schema::table('exchange_participants', function (Blueprint $table): void {
            $table->foreign(['exchange_id', 'recipient_id'], 'giftroll_recipient_same_exchange')
                ->references(['exchange_id', 'id'])->on('exchange_participants');
        });
    }

    public function down(): void
    {
        Schema::table('exchange_participants', function (Blueprint $table): void {
            $table->dropForeign('giftroll_recipient_same_exchange');
        });
        Schema::table('exchange_participants', function (Blueprint $table): void {
            $table->dropUnique('giftroll_recipient_once');
            $table->dropUnique('giftroll_participant_exchange_id_unique');
            $table->char('legacy_return_code_hash', 64)->nullable()->unique();
            $table->char('reveal_token_hash', 64)->nullable()->unique();
        });
        Schema::table('exchanges', function (Blueprint $table): void {
            $table->char('shared_code_hash', 64)->nullable()->unique();
            $table->text('encrypted_shared_code')->nullable();
            $table->char('draw_exchange_code_hash', 64)->nullable()->unique();
            $table->text('encrypted_draw_exchange_code')->nullable();
        });
    }
};
