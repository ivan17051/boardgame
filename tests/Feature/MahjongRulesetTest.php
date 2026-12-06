<?php

namespace Tests\Feature;

use App\Models\MahjongRuleset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MahjongRulesetTest extends TestCase
{
    public function test_admin_points_drive_guest_calculation_and_only_published_guides_are_visible(): void
    {
        $this->app['config']->set('database.default', 'mahjong_test');
        $this->app['config']->set('database.connections.mahjong_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        try {
            $migration = require database_path('migrations/2026_12_04_000001_create_mahjong_rulesets_table.php');
            $migration->up();

            $seed = MahjongRuleset::query()->sole();
            $this->actingAs(new User(['role' => 'admin']))
                ->get(route('mahjong-rulesets.edit', $seed))
                ->assertOk()
                ->assertSee('contenteditable="true"', false)
                ->assertSee('Palet ubin Mahjong')
                ->assertSee('Buat contoh ubin')
                ->assertSee('Pratinjau ponsel')
                ->assertSee('data-mahjong-tile="Pin1"', false);
            $this->assertStringContainsString('/public/assets/img/mahjong/Pin1.png', $seed->guide);
            $this->assertStringNotContainsString('{{ asset', $seed->guide);

            $payload = [
                'title' => 'Aturan klub',
                'guide' => '<h2>Panduan klub</h2><p onclick="alert(1)">Isi panduan <img data-mahjong-tile="Pin1" src="https://example.com/image.png" width="900" style="height:1px" alt="Custom"></p><div data-guide-points="1">Placeholder</div><script>alert(2)</script>',
                'published' => false,
                'points' => array_fill_keys(array_keys($seed->points), 0),
                'ron_multiplier' => 2,
                'tsumo_multiplier' => 1,
            ];

            $this->actingAs(new User(['role' => 'staff']))
                ->postJson(route('mahjong-rulesets.store'), $payload)
                ->assertForbidden();

            $this->actingAs(new User(['role' => 'admin']))
                ->post(route('mahjong-rulesets.store'), $payload)
                ->assertRedirect(route('mahjong-rulesets.index'));

            $ruleset = MahjongRuleset::query()->where('title', $payload['title'])->sole();
            $this->assertStringContainsString('src="/public/assets/img/mahjong/Pin1.png"', $ruleset->guide);
            $this->assertStringContainsString('alt="1 Lingkaran" width="300" height="400"', $ruleset->guide);
            $this->assertStringNotContainsString('example.com', $ruleset->guide);
            $this->assertStringNotContainsString('style=', $ruleset->guide);
            $calculate = route('public.mahjong-rulesets.calculate', $ruleset);
            $hand = [
                'tiles' => '1m 2m 3m, 2p 3p 4p, 6s 7s 8s, ton ton ton, 5p 5p',
                'winner' => 1,
                'method' => 'ron',
                'discarder' => 2,
                'closed' => false,
            ];

            $this->postJson($calculate, $hand)->assertNotFound();
            $this->get(route('guest.mahjong-score.index'))->assertOk()->assertDontSee('Panduan klub');

            $context = htmlspecialchars(json_encode(array_diff_key($hand, ['tiles' => true])), ENT_QUOTES, 'UTF-8');
            $example = '<div class="guide-example" data-guide-score="'.$context.'"><div class="guide-winning-hand">';
            foreach (['Man1 Man2 Man3', 'Pin2 Pin3 Pin4', 'Sou6 Sou7 Sou8', 'Ton Ton Ton', 'Pin5 Pin5'] as $group) {
                $example .= '<div class="guide-tiles">';
                foreach (explode(' ', $group) as $tile) {
                    $example .= '<img data-mahjong-tile="'.$tile.'">';
                }
                $example .= '</div>';
            }
            $payload['guide'] .= $example.'</div></div>';
            $payload['published'] = true;
            $payload['points']['base'] = 1;
            $payload['points']['pong_outside'] = 5;
            $this->put(route('mahjong-rulesets.update', $ruleset), $payload)->assertRedirect();

            $this->postJson($calculate, $hand)
                ->assertOk()
                ->assertJsonPath('total', 6)
                ->assertJsonPath('scores.1', 12)
                ->assertJsonPath('scores.2', -12);
            $this->get(route('guest.mahjong-score.index'))->assertOk()->assertSee('Nilai tangan 6 (Nilai dasar +1, Pong terminal / honor +5)');

            $payload['points']['pong_outside'] = 8;
            $this->put(route('mahjong-rulesets.update', $ruleset), $payload)->assertRedirect();
            $this->postJson($calculate, $hand)->assertOk()->assertJsonPath('total', 9);
            $preview = $hand + $payload;
            $preview['points']['pong_outside'] = 20;
            $this->postJson(route('mahjong-rulesets.preview-score'), $preview)
                ->assertOk()->assertJsonPath('total', 21);
            $this->assertEquals(8, $ruleset->fresh()->points['pong_outside']);
            $this->postJson($calculate, array_merge($hand, ['method' => 'tsumo']))
                ->assertOk()
                ->assertJsonPath('scores.1', 27)
                ->assertJsonPath('scores.2', -9)
                ->assertJsonPath('scores.3', -9)
                ->assertJsonPath('scores.4', -9);
            $this->postJson($calculate, array_merge($hand, ['tiles' => 'ton ton ton, ton ton, 1m 2m 3m, 1p 2p 3p, 1s 2s 3s']))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('tiles');

            $this->get(route('guest.mahjong-score.index'))
                ->assertOk()
                ->assertSee('Panduan klub')
                ->assertSee('id="calculatorHandTiles"', false)
                ->assertSee('data-tile-code="1p"', false)
                ->assertSee('Nilai tangan 9 (Nilai dasar +1, Pong terminal / honor +8)')
                ->assertSee('data-point="pong_outside">8</td>', false)
                ->assertSee('data-mahjong-tile="Pin1"', false)
                ->assertDontSee('onclick="alert(1)"', false)
                ->assertDontSee('alert(2)');

            $response = $this->post(route('mahjong-rulesets.duplicate', $ruleset));
            $copy = MahjongRuleset::query()->where('title', 'Aturan klub (Salin)')->sole();
            $response->assertRedirect(route('mahjong-rulesets.edit', $copy));
            $this->assertFalse($copy->published);
            $this->assertSame($ruleset->fresh()->guide, $copy->guide);
            $this->assertSame($ruleset->fresh()->points, $copy->points);

            $this->delete(route('mahjong-rulesets.destroy', $ruleset))
                ->assertRedirect(route('mahjong-rulesets.index'));
            $this->postJson($calculate, $hand)->assertNotFound();
        } finally {
            DB::purge('mahjong_test');
        }
    }
}
