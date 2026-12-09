<?php

namespace App\Support;

use App\Models\MahjongRuleset;
use Illuminate\Validation\ValidationException;

class MahjongHandCalculator
{
    public const LABELS = [
        'base' => 'Nilai dasar',
        'pair_simple' => 'Pasangan simples',
        'pair_outside' => 'Pasangan terminal / honor',
        'pong_simple' => 'Pong simples',
        'pong_outside' => 'Pong terminal / honor',
        'kong_simple' => 'Kong simples',
        'kong_outside' => 'Kong terminal / honor',
        'all_simples' => 'All Simples',
        'right_wind' => 'Right Winds',
        'right_flower' => 'Right Flower',
        'no_flower' => 'No Flower',
        'closed' => 'Closed Hand',
        'all_sequences' => 'All Sequence',
        'all_triplets' => 'All Triplets',
        'half_flush' => 'Half-Flush',
        'seven_pairs' => 'Seven Pairs',
        'full_flush' => 'Full Flush',
    ];

    public const WINDS = ['ton', 'nan', 'shaa', 'pei'];

    public static function validateInput(array $input): array
    {
        $input = \Illuminate\Support\Facades\Validator::make($input, [
            'tiles' => ['required', 'string', 'max:200'],
            'winner' => ['required', 'integer', 'between:1,4'],
            'method' => ['required', 'in:ron,tsumo'],
            'discarder' => ['exclude_unless:method,ron', 'required', 'integer', 'between:1,4', 'different:winner'],
            'closed' => ['required', 'boolean'],
            'flowers' => ['sometimes', 'array', 'max:4'],
            'flowers.*' => ['integer', 'between:1,4', 'distinct'],
        ])->validate();

        $input['winner'] = (int) $input['winner'];
        $input['discarder'] = isset($input['discarder']) ? (int) $input['discarder'] : null;

        return $input;
    }

    public static function score(MahjongRuleset $ruleset, array $input): array
    {
        $sets = self::sets($input['tiles']);
        $sevenPairs = self::validateHand($sets);
        $tiles = array_merge(...array_column($sets, 'tiles'));
        $types = array_column($sets, 'type');
        $matches = ['base'];
        $custom = [];
        $overrides = MahjongGuide::pointOverrides($ruleset->guide);
        $handKey = self::key($sets);
        $wind = self::WINDS[$input['winner'] - 1];

        foreach ($sets as $set) {
            $key = self::key([$set]);
            if (isset($overrides[$key])) {
                $custom[$key] = ($custom[$key] ?? 0) + $overrides[$key];
            } elseif ($set['type'] !== 'sequence') {
                $matches[] = $set['type'].$set['suffix'];
            }

            if (in_array($set['type'], ['pong', 'kong'], true) && $set['tiles'][0] === $wind) {
                $matches[] = 'right_wind';
            }
        }

        $numberTiles = array_filter($tiles, fn ($tile) => strlen($tile) === 2);
        $hasHonors = count($numberTiles) !== count($tiles);
        $oneSuit = count(array_unique(array_map(fn ($tile) => $tile[1], $numberTiles))) === 1;
        $sequences = array_count_values($types)['sequence'] ?? 0;
        $flowers = $input['flowers'] ?? [];

        $bonuses = [
            'all_simples' => ! preg_grep('/^(?![2-8][mps]$)/', $tiles),
            'right_flower' => in_array($input['winner'], array_map('intval', $flowers), true),
            'no_flower' => $flowers === [],
            'closed' => $input['closed'],
            'all_sequences' => $sequences === 4 && ! $hasHonors,
            'all_triplets' => ! $sevenPairs && $sequences === 0,
            'half_flush' => $oneSuit && $hasHonors,
            'seven_pairs' => $sevenPairs,
            'full_flush' => $oneSuit && ! $hasHonors,
        ];

        $breakdown = [];
        foreach (array_count_values(array_merge($matches, array_keys(array_filter($bonuses)))) as $key => $quantity) {
            $points = ($ruleset->points[$key] ?? 0) * $quantity;
            if ($points !== 0) {
                $breakdown[] = ['label' => self::LABELS[$key], 'points' => $points];
            }
        }

        foreach ($custom as $key => $points) {
            if ($points !== 0) {
                $breakdown[] = ['label' => 'Susunan '.$key, 'points' => $points];
            }
        }
        if (isset($overrides[$handKey])) {
            $breakdown = [['label' => 'Susunan tangan', 'points' => $overrides[$handKey]]];
        }

        $total = array_sum(array_column($breakdown, 'points'));
        $scores = array_fill(1, 4, 0);
        foreach ($scores as $seat => $points) {
            if ($seat === $input['winner']) {
                continue;
            }
            $payment = $input['method'] === 'tsumo'
                ? $total * $ruleset->tsumo_multiplier
                : ($seat === $input['discarder'] ? $total * $ruleset->ron_multiplier : 0);
            $scores[$seat] = -$payment;
            $scores[$input['winner']] += $payment;
        }

        $parts = array_map(fn ($item) => $item['label'].' +'.$item['points'], $breakdown);
        $summary = 'Nilai tangan '.$total;
        if ($parts) {
            $summary .= ' ('.implode(', ', $parts).')';
        }
        $summary .= '. '.ucfirst($input['method']).' - pemenang menerima '.$scores[$input['winner']].' poin.';

        return compact('total', 'breakdown', 'scores', 'summary');
    }

    public static function arrangementKey(string $tiles): string
    {
        $sets = self::sets($tiles);
        if (count($sets) !== 1) {
            self::validateHand($sets);
        }

        return self::key($sets);
    }

    private static function key(array $sets): string
    {
        $groups = array_map(fn ($set) => implode(' ', $set['tiles']), $sets);
        sort($groups);

        return implode(', ', $groups);
    }

    private static function sets(string $input): array
    {
        $groups = preg_split('/\s*[,;\r\n]+\s*/', strtolower(trim($input)), -1, PREG_SPLIT_NO_EMPTY);
        $sets = [];
        foreach ($groups as $group) {
            $tiles = preg_split('/\s+/', trim($group));
            sort($tiles);
            foreach ($tiles as $tile) {
                if (! preg_match('/^(?:[1-9][mps]|ton|nan|shaa|pei|haku|hatsu|chun)$/D', $tile)) {
                    self::invalid('Kode ubin tidak dikenal.');
                }
            }

            $count = count($tiles);
            $first = $tiles[0];
            if (count(array_unique($tiles)) === 1 && $count >= 2 && $count <= 4) {
                $type = [2 => 'pair', 3 => 'pong', 4 => 'kong'][$count];
            } elseif ($count === 3 && strlen($first) === 2
                && $tiles[1] === ((int) $first[0] + 1).$first[1]
                && $tiles[2] === ((int) $first[0] + 2).$first[1]) {
                $type = 'sequence';
            } else {
                self::invalid('Set harus berupa pasangan, urutan, pong, atau kong.');
            }

            $suffix = preg_match('/^[2-8][mps]$/D', $first) ? '_simple' : '_outside';
            $sets[] = compact('tiles', 'type', 'suffix');
        }

        return $sets;
    }

    private static function validateHand(array $sets): bool
    {
        $counts = $sets ? array_count_values(array_merge(...array_column($sets, 'tiles'))) : [];
        $pairs = array_count_values(array_column($sets, 'type'))['pair'] ?? 0;
        $sevenPairs = $pairs === 7 && count($sets) === 7 && count($counts) === 7;
        if ((! $sevenPairs && (count($sets) !== 5 || $pairs !== 1)) || max($counts ?: [0]) > 4) {
            self::invalid('Masukkan empat set dan satu pasangan, atau tujuh pasangan berbeda. Setiap ubin maksimal empat.');
        }

        return $sevenPairs;
    }

    private static function invalid(string $message): void
    {
        throw ValidationException::withMessages(['tiles' => $message]);
    }
}
