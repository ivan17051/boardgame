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
            $this->assertStringContainsString('/public/assets/img/mahjong/Pin1.png', $seed->guide);
            $this->assertStringNotContainsString('{{ asset', $seed->guide);

            $payload = [
                'title' => 'Aturan klub',
                'guide' => '<h2>Panduan klub</h2><p onclick="alert(1)">Isi panduan</p><script>alert(2)</script>',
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

            $payload['published'] = true;
            $payload['points']['base'] = 1;
            $payload['points']['pong_outside'] = 5;
            $this->put(route('mahjong-rulesets.update', $ruleset), $payload)->assertRedirect();

            $this->postJson($calculate, $hand)
                ->assertOk()
                ->assertJsonPath('total', 6)
                ->assertJsonPath('scores.1', 12)
                ->assertJsonPath('scores.2', -12);

            $payload['points']['pong_outside'] = 8;
            $this->put(route('mahjong-rulesets.update', $ruleset), $payload)->assertRedirect();
            $this->postJson($calculate, $hand)->assertOk()->assertJsonPath('total', 9);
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
                ->assertDontSee('onclick="alert(1)"', false)
                ->assertDontSee('alert(2)');

            $this->delete(route('mahjong-rulesets.destroy', $ruleset))
                ->assertRedirect(route('mahjong-rulesets.index'));
            $this->postJson($calculate, $hand)->assertNotFound();
        } finally {
            DB::purge('mahjong_test');
        }
    }
}
