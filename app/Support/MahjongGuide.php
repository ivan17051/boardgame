<?php

namespace App\Support;

use App\Models\MahjongRuleset;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MahjongGuide
{
    public static function read(?string $stored): array
    {
        $guide = json_decode($stored ?? '', true);

        if (! is_array($guide) || ! isset($guide['intro'], $guide['instructions'], $guide['examples'])) {
            return MahjongGuideHtml::import($stored ?? '');
        }

        foreach ($guide['examples'] as &$example) {
            $example['groups'] = self::canonicalGroups($example['groups']);
        }

        return $guide;
    }

    public static function validate(string $json, MahjongRuleset $ruleset): array
    {
        $guide = Validator::make(['guide' => json_decode($json, true)], [
            'guide' => ['required', 'array:intro,instructions,examples,rich_text'],
            'guide.intro' => ['present', 'nullable', 'string', 'max:5000'],
            'guide.instructions' => ['present', 'nullable', 'string', 'max:20000'],
            'guide.rich_text' => ['sometimes', 'boolean'],
            'guide.examples' => ['present', 'array', 'max:100'],
            'guide.examples.*' => ['required', 'array:caption,groups,score,points'],
            'guide.examples.*.caption' => ['present', 'nullable', 'string', 'max:1000'],
            'guide.examples.*.groups' => ['required', 'array', 'max:18'],
            'guide.examples.*.groups.*' => ['required', 'array', 'max:4'],
            'guide.examples.*.groups.*.*' => ['required', 'string', Rule::in(array_merge(array_keys(MahjongGuideHtml::tiles()), ['Haku']))],
            'guide.examples.*.points' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'guide.examples.*.score' => ['present', 'nullable', 'array:method,winner,discarder,closed,flowers'],
        ])->validate()['guide'];

        $guide['examples'] = array_values($guide['examples']);
        $scoredArrangements = [];
        foreach ($guide['examples'] as $index => &$example) {
            $example['caption'] = trim($example['caption'] ?? '');
            $example['groups'] = array_values(array_map('array_values', self::canonicalGroups($example['groups'])));
            if (isset($example['points'])) {
                $example['points'] = (int) $example['points'];
                try {
                    $key = MahjongHandCalculator::arrangementKey(self::codes($example));
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['guide' => 'Contoh '.($index + 1).': '.collect($error->errors())->flatten()->first()]);
                }
                if (isset($scoredArrangements[$key])) {
                    throw ValidationException::withMessages(['guide' => 'Poin untuk susunan pada contoh '.($index + 1).' sudah ditentukan.']);
                }
                $scoredArrangements[$key] = true;
            }
            if ($example['score'] === null) {
                continue;
            }
            try {
                $input = self::hand($example);
                MahjongHandCalculator::score($ruleset, $input);
                unset($input['tiles']);
                $example['score'] = $input;
            } catch (ValidationException $error) {
                throw ValidationException::withMessages([
                    'guide' => 'Contoh '.($index + 1).': '.collect($error->errors())->flatten()->first(),
                ]);
            }
        }

        foreach (['intro', 'instructions'] as $field) {
            $guide[$field] = trim($guide[$field] ?? '');
            if (! empty($guide['rich_text'])) {
                $guide[$field] = MahjongGuideHtml::textHtml($guide[$field], true);
            }
        }
        if ($guide['intro'] === '' && $guide['instructions'] === '' && $guide['examples'] === []) {
            throw ValidationException::withMessages(['guide' => 'Isi teks panduan atau tambahkan contoh ubin.']);
        }

        return $guide;
    }

    public static function summary(array $example, MahjongRuleset $ruleset): ?string
    {
        if ($example['score'] === null) {
            return null;
        }

        try {
            return MahjongHandCalculator::score($ruleset, self::hand($example))['summary'];
        } catch (ValidationException $error) {
            return 'Poin contoh tidak dapat dihitung.';
        }
    }

    public static function pointOverrides(?string $stored): array
    {
        $guide = json_decode($stored ?? '', true);
        $overrides = [];
        foreach ($guide['examples'] ?? [] as $example) {
            if (isset($example['points'])) {
                $overrides[MahjongHandCalculator::arrangementKey(self::codes($example))] = (int) $example['points'];
            }
        }

        return $overrides;
    }

    private static function canonicalGroups(array $groups): array
    {
        return array_map(function ($group) {
            return array_map([MahjongGuideHtml::class, 'canonicalTile'], $group);
        }, $groups);
    }

    private static function codes(array $example): string
    {
        $groups = array_map(function ($group) {
            return implode(' ', array_map([MahjongGuideHtml::class, 'tileCode'], $group));
        }, $example['groups']);

        return implode(', ', $groups);
    }

    private static function hand(array $example): array
    {
        return MahjongHandCalculator::validateInput($example['score'] + ['tiles' => self::codes($example)]);
    }
}
