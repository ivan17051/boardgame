<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_members', function (Blueprint $table) {
            $table->string('score_code_hash', 64)->nullable();
            $table->timestamp('score_code_expires_at')->nullable();
        });
        Schema::table('rental_mahjong_player', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->constrained('m_members')->nullOnDelete();
            $table->unique(['session_id', 'member_id'], 'mahjong_seat_member_unique');
        });
    }

    public function down(): void
    {
        Schema::table('rental_mahjong_player', function (Blueprint $table) {
            $table->dropUnique('mahjong_seat_member_unique');
            $table->dropConstrainedForeignId('member_id');
        });
        Schema::table('m_members', function (Blueprint $table) {
            $table->dropColumn(['score_code_hash', 'score_code_expires_at']);
        });
    }
};
