<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_members', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('no_hp', 16)->unique();
            $table->date('tgl_lahir')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('password')->nullable();
            $table->string('activation_hash', 64)->nullable()->unique();
            $table->timestamp('activation_expires_at')->nullable();
            $table->timestamps();
        });

        foreach (['rental', 'meja_booking'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('member_id')->nullable()->constrained('m_members')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['meja_booking', 'rental'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('member_id');
            });
        }

        Schema::dropIfExists('m_members');
    }
};
