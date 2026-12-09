<?php

namespace App\Http\Controllers;

use App\Models\MahjongRuleset;
use App\Support\MahjongGuide;
use App\Support\MahjongGuideHtml;
use App\Support\MahjongHandCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class MahjongRulesetController extends Controller
{
    public function index()
    {
        return view('mahjong-rulesets.index', ['rulesets' => MahjongRuleset::query()->orderBy('id')->get()]);
    }

    public function create()
    {
        return $this->form(new MahjongRuleset(['ron_multiplier' => 2, 'tsumo_multiplier' => 1]));
    }

    public function store(Request $request)
    {
        MahjongRuleset::query()->create($this->validateRuleset($request));

        return redirect()->route('mahjong-rulesets.index')->with('success', 'Aturan Mahjong dibuat.');
    }

    public function edit(MahjongRuleset $mahjongRuleset)
    {
        return $this->form($mahjongRuleset);
    }

    public function update(Request $request, MahjongRuleset $mahjongRuleset)
    {
        $mahjongRuleset->update($this->validateRuleset($request));

        return back()->with('success', 'Aturan Mahjong disimpan.');
    }

    public function destroy(MahjongRuleset $mahjongRuleset)
    {
        $mahjongRuleset->delete();

        return redirect()->route('mahjong-rulesets.index')->with('success', 'Aturan Mahjong dihapus.');
    }

    public function duplicate(MahjongRuleset $mahjongRuleset)
    {
        $draft = $mahjongRuleset->replicate();
        $draft->title = mb_substr($draft->title, 0, 246).' (Salin)';
        $draft->published = false;
        $draft->save();

        return redirect()->route('mahjong-rulesets.edit', $draft)->with('success', 'Salinan tersimpan sebagai draf.');
    }

    public function previewGuide(Request $request)
    {
        $attributes = $this->validateRuleset($request);
        $ruleset = new MahjongRuleset($attributes);

        return view('partials.mahjong-guide-content', [
            'ruleset' => $ruleset,
            'guide' => MahjongGuide::read($ruleset->guide),
        ]);
    }

    public function previewScore(Request $request)
    {
        $settings = $request->validate($this->scoringRules());

        $ruleset = new MahjongRuleset($settings);
        if ($request->filled('guide')) {
            $json = $request->validate(['guide' => ['required', 'string', 'max:250000']])['guide'];
            $ruleset->guide = json_encode(MahjongGuide::validate($json, $ruleset), JSON_THROW_ON_ERROR);
        }

        return response()->json(MahjongHandCalculator::score($ruleset, MahjongHandCalculator::validateInput($request->all())));
    }

    public function calculate(Request $request, MahjongRuleset $mahjongRuleset)
    {
        abort_unless($mahjongRuleset->published, 404);

        return response()->json(MahjongHandCalculator::score($mahjongRuleset, MahjongHandCalculator::validateInput($request->all())));
    }

    private function form(MahjongRuleset $ruleset)
    {
        return view('mahjong-rulesets.form', [
            'ruleset' => $ruleset,
            'labels' => MahjongHandCalculator::LABELS,
            'tileGroups' => MahjongGuideHtml::tileGroups() + ['Varian ubin' => ['Haku-ornate' => 'Naga putih']],
            'guide' => MahjongGuide::read($ruleset->guide),
        ]);
    }

    private function scoringRules(): array
    {
        $keys = array_keys(MahjongHandCalculator::LABELS);
        $rules = [
            'ron_multiplier' => ['required', 'integer', 'between:1,10'],
            'tsumo_multiplier' => ['required', 'integer', 'between:1,10'],
            'points' => ['required', 'array:'.implode(',', $keys)],
        ];

        foreach ($keys as $key) {
            $rules['points.'.$key] = ['required', 'integer', 'between:0,100'];
        }

        return $rules;
    }

    private function validateRuleset(Request $request): array
    {
        $validated = $request->validate($this->scoringRules() + [
            'title' => ['required', 'string', 'max:255'],
            'guide' => ['required', 'string', 'max:250000'],
            'published' => ['required', 'boolean'],
        ]);
        $validated['guide'] = json_encode(
            MahjongGuide::validate($validated['guide'], new MahjongRuleset(Arr::except($validated, ['guide']))),
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        return $validated;
    }
}
