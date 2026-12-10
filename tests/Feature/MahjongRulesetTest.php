<?php

namespace Tests\Feature;

use App\Models\MahjongRuleset;
use App\Models\User;
use App\Support\MahjongGuide;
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
                ->assertSee('id="guideIntro"', false)
                ->assertDontSee('contenteditable="true"', false)
                ->assertSeeInOrder(['1. Isi panduan', '2. Nilai bawaan, bonus, dan pengali', '3. Contoh ubin'])
                ->assertSee('Palet ubin Mahjong')
                ->assertSee('data-mahjong-tile="Haku-ornate" data-tile-code="haku"', false)
                ->assertDontSee('/Haku.png', false)
                ->assertSee('tinymce@8.9.0')
                ->assertSee('id="guideEnableScore"', false)
                ->assertSee('id="guideExamplePoints"', false)
                ->assertSee('Buat contoh ubin')
                ->assertSee('Pratinjau ponsel')
                ->assertSee('data-mahjong-tile="Pin1"', false);
            $this->assertStringContainsString('/public/assets/img/mahjong/Pin1.png', $seed->guide);
            $this->assertStringNotContainsString('{{ asset', $seed->guide);

            $import = MahjongGuide::read($seed->guide);
            $this->assertStringContainsString('Giliran berjalan', $import['instructions']);
            $this->assertGreaterThan(20, count($import['examples']));
            $this->assertStringContainsString('13 Rakyat', implode(' ', array_column($import['examples'], 'caption')));
            $this->assertCount(2, array_filter(array_column($import['examples'], 'score')));
            $this->putJson(route('mahjong-rulesets.update', $seed), [
                'title' => $seed->title,
                'published' => true,
                'guide' => json_encode($import),
                'points' => $seed->points,
                'ron_multiplier' => $seed->ron_multiplier,
                'tsumo_multiplier' => $seed->tsumo_multiplier,
            ])->assertRedirect();
            $this->assertSame(count($import['examples']), count(MahjongGuide::read($seed->fresh()->guide)['examples']));

            $guide = [
                'intro' => 'Panduan klub',
                'instructions' => '<script>teks biasa</script>',
                'examples' => [['caption' => 'Satu ubin', 'groups' => [['Pin1']], 'score' => null]],
            ];
            $payload = [
                'title' => 'Aturan klub',
                'guide' => json_encode($guide),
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
            $this->assertSame($guide, MahjongGuide::read($ruleset->guide));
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

            $guide['examples'][] = [
                'caption' => 'Contoh Ron',
                'groups' => [
                    ['Man1', 'Man2', 'Man3'],
                    ['Pin2', 'Pin3', 'Pin4'],
                    ['Sou6', 'Sou7', 'Sou8'],
                    ['Ton', 'Ton', 'Ton'],
                    ['Pin5', 'Pin5'],
                ],
                'score' => array_diff_key($hand, ['tiles' => true]),
            ];
            $payload['guide'] = json_encode($guide);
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
            $mobile = $payload;
            $mobile['points']['pong_outside'] = 20;
            $this->post(route('mahjong-rulesets.preview-guide'), $mobile)
                ->assertOk()->assertSee('Nilai tangan 21')->assertSee('data-point="pong_outside">20</td>', false);

            $invalid = $guide;
            $invalid['examples'][0]['groups'][0][0] = 'MissingTile';
            $this->putJson(route('mahjong-rulesets.update', $ruleset), array_replace($payload, ['guide' => json_encode($invalid)]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('guide.examples.0.groups.0.0');
            $this->putJson(route('mahjong-rulesets.update', $ruleset), array_replace($payload, ['guide' => '<h2>Freeform HTML</h2>']))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('guide');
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
                ->assertSee('&lt;script&gt;teks biasa&lt;/script&gt;', false)
                ->assertDontSee('<script>teks biasa</script>', false);

            $guide['examples'][0]['groups'] = [['Haku']];
            $guide['rich_text'] = true;
            $guide['intro'] = '<p><strong onclick="alert(1)">Panduan klub</strong></p><script>alert(2)</script>';
            $guide['instructions'] = '<h4>Ketentuan</h4><ul><li>Cara bermain</li></ul><p><a href="https://example.com/aturan">Referensi</a> <a href="javascript:alert(3)">Tautan</a></p>';
            $guide['examples'][] = ['caption' => 'Pong Timur', 'groups' => [['Ton', 'Ton', 'Ton']], 'points' => 11, 'score' => null];
            $payload['guide'] = json_encode($guide);
            $this->put(route('mahjong-rulesets.update', $ruleset), $payload)->assertRedirect();
            $this->postJson($calculate, $hand)
                ->assertOk()->assertJsonPath('total', 12)->assertJsonPath('scores.1', 24);
            $this->get(route('guest.mahjong-score.index'))->assertOk()
                ->assertSee('<strong>Panduan klub</strong>', false)
                ->assertSee('<h4>Ketentuan</h4>', false)
                ->assertSee('<ul><li>Cara bermain</li></ul>', false)
                ->assertSee('<a href="https://example.com/aturan">Referensi</a>', false)
                ->assertDontSee('javascript:alert(3)', false)
                ->assertSee('data-mahjong-tile="Haku-ornate"', false)
                ->assertDontSee('/Haku.png', false)
                ->assertSee('Poin susunan: 11')
                ->assertSee('Nilai tangan 12')
                ->assertDontSee('alert(2)');

            $guide['examples'][1]['points'] = 20;
            $payload['guide'] = json_encode($guide);
            $this->put(route('mahjong-rulesets.update', $ruleset), $payload)->assertRedirect();
            $reordered = array_replace($hand, ['tiles' => '5p 5p, ton ton ton, 8s 7s 6s, 2p 4p 3p, 3m 2m 1m']);
            $this->postJson($calculate, $reordered)
                ->assertOk()->assertJsonPath('total', 20)->assertJsonPath('scores.1', 40);
            $this->get(route('guest.mahjong-score.index'))->assertOk()->assertSee('Nilai tangan 20');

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
