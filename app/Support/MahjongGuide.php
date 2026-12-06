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

        return is_array($guide) && isset($guide['intro'], $guide['instructions'], $guide['examples'])
            ? $guide
            : MahjongGuideHtml::import($stored ?? '');
    }

    public static function validate(string $json, MahjongRuleset $ruleset): array
    {
        $guide = Validator::make(['guide' => json_decode($json, true)], [
            'guide' => ['required', 'array:intro,instructions,examples'],
            'guide.intro' => ['present', 'nullable', 'string', 'max:5000'],
            'guide.instructions' => ['present', 'nullable', 'string', 'max:20000'],
            'guide.examples' => ['present', 'array', 'max:100'],
            'guide.examples.*' => ['required', 'array:caption,groups,score'],
            'guide.examples.*.caption' => ['present', 'nullable', 'string', 'max:1000'],
            'guide.examples.*.groups' => ['required', 'array', 'max:18'],
            'guide.examples.*.groups.*' => ['required', 'array', 'max:4'],
            'guide.examples.*.groups.*.*' => ['required', 'string', Rule::in(array_keys(MahjongGuideHtml::tiles()))],
            'guide.examples.*.score' => ['present', 'nullable', 'array:method,winner,discarder,closed,flowers'],
        ])->validate()['guide'];

        $guide['examples'] = array_values($guide['examples']);
        foreach ($guide['examples'] as $index => &$example) {
            $example['caption'] = trim($example['caption'] ?? '');
            $example['groups'] = array_values(array_map('array_values', $example['groups']));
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

        $guide['intro'] = trim($guide['intro'] ?? '');
        $guide['instructions'] = trim($guide['instructions'] ?? '');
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

    private static function hand(array $example): array
    {
        $groups = array_map(function ($group) {
            return implode(' ', array_map([MahjongGuideHtml::class, 'tileCode'], $group));
        }, $example['groups']);

        return MahjongHandCalculator::validateInput($example['score'] + ['tiles' => implode(', ', $groups)]);
    }
}
