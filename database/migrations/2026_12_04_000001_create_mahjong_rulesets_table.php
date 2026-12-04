<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $guide = file_get_contents(resource_path('views/partials/mahjong-guide.blade.php'));
        $guide = preg_replace("~\\{\\{ asset\\('public/assets/img/mahjong/([\\w-]+\\.png)'\\) \\}\\}~", '/public/assets/img/mahjong/$1', $guide);

        Schema::create('mahjong_rulesets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('guide');
            $table->boolean('published')->default(false);
            $table->json('points');
            $table->unsignedSmallInteger('ron_multiplier');
            $table->unsignedSmallInteger('tsumo_multiplier');
            $table->timestamps();
        });

        DB::table('mahjong_rulesets')->insert([
            'title' => 'Omahjong House Rules',
            'guide' => $guide,
            'published' => true,
            'points' => json_encode([
                'base' => 1, 'pair_simple' => 0, 'pair_outside' => 1,
                'pong_simple' => 1, 'pong_outside' => 2, 'kong_simple' => 2, 'kong_outside' => 4,
                'all_simples' => 1, 'right_wind' => 1, 'right_flower' => 1, 'no_flower' => 1,
                'closed' => 2, 'all_sequences' => 2, 'all_triplets' => 6,
                'half_flush' => 6, 'seven_pairs' => 7, 'full_flush' => 13,
            ], JSON_THROW_ON_ERROR),
            'ron_multiplier' => 2,
            'tsumo_multiplier' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('mahjong_rulesets');
    }
};
