<div data-mahjong-guides>
  @forelse ($mahjongRulesets as $ruleset)
    @if ($loop->first && $mahjongRulesets->count() > 1)
      <label for="mahjongGuideChoice" class="form-label">Aturan Mahjong</label>
      <select id="mahjongGuideChoice" class="form-select mb-3">
        @foreach ($mahjongRulesets as $choice)
          <option value="{{ $choice->id }}">{{ $choice->title }}</option>
        @endforeach
      </select>
    @endif
    <article class="score-card guide-card mb-3" data-guide-id="{{ $ruleset->id }}" @if(!$loop->first) hidden @endif>
      <h2>{{ $ruleset->title }}</h2>
      {!! str_replace(
          \App\Support\MahjongGuideHtml::POINTS_BLOCK,
          view('partials.mahjong-guide-points', ['ruleset' => $ruleset])->render(),
          \App\Support\MahjongGuideHtml::clean($ruleset->guide, true, $ruleset)
      ) !!}
    </article>
  @empty
    <p>Belum ada panduan Mahjong yang terbit.</p>
  @endforelse
</div>
@if ($mahjongRulesets->count() > 1)
  <script>
    document.getElementById('mahjongGuideChoice').addEventListener('change', function () {
      document.querySelectorAll('[data-mahjong-guides] [data-guide-id]').forEach((guide) => {
        guide.hidden = guide.dataset.guideId !== this.value;
      });
    });
  </script>
@endif
