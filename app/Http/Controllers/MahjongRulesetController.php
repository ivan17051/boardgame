<?php

namespace App\Http\Controllers;

use App\Models\MahjongRuleset;
use App\Support\MahjongGuideHtml;
use App\Support\MahjongHandCalculator;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

    public function calculate(Request $request, MahjongRuleset $mahjongRuleset)
    {
        abort_unless($mahjongRuleset->published, 404);

        $input = $request->validate([
            'tiles' => ['required', 'string', 'max:200'],
            'winner' => ['required', 'integer', 'between:1,4'],
            'method' => ['required', 'in:ron,tsumo'],
            'discarder' => ['exclude_unless:method,ron', 'required', 'integer', 'between:1,4', 'different:winner'],
            'closed' => ['required', 'boolean'],
            'flowers' => ['sometimes', 'array', 'max:4'],
            'flowers.*' => ['integer', 'between:1,4', 'distinct'],
        ]);

        $input['winner'] = (int) $input['winner'];
        $input['discarder'] = isset($input['discarder']) ? (int) $input['discarder'] : null;

        return response()->json(MahjongHandCalculator::score($mahjongRuleset, $input));
    }

    private function form(MahjongRuleset $ruleset)
    {
        return view('mahjong-rulesets.form', [
            'ruleset' => $ruleset,
            'labels' => MahjongHandCalculator::LABELS,
            'tileGroups' => MahjongGuideHtml::tileGroups(),
        ]);
    }

    private function validateRuleset(Request $request): array
    {
        $keys = array_keys(MahjongHandCalculator::LABELS);
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'guide' => ['required', 'string', 'max:250000'],
            'published' => ['required', 'boolean'],
            'ron_multiplier' => ['required', 'integer', 'between:1,10'],
            'tsumo_multiplier' => ['required', 'integer', 'between:1,10'],
            'points' => ['required', 'array:'.implode(',', $keys)],
        ];

        foreach ($keys as $key) {
            $rules['points.'.$key] = ['required', 'integer', 'between:0,100'];
        }

        $validated = $request->validate($rules);
        $validated['guide'] = MahjongGuideHtml::clean($validated['guide'], false);
        $text = html_entity_decode(strip_tags($validated['guide']), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (! preg_match('/\S/u', $text) && strpos($validated['guide'], '<img ') === false) {
            throw ValidationException::withMessages(['guide' => 'Isi panduan wajib diisi.']);
        }

        return $validated;
    }
}
