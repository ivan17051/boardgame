<h2>{{ $ruleset->title }}</h2>
@if ($guide['intro'] !== '')
  <div class="mahjong-guide-rich">{!! \App\Support\MahjongGuideHtml::textHtml($guide['intro'], ! empty($guide['rich_text'])) !!}</div>
@endif

@if ($guide['instructions'] !== '')
  <h3>Cara bermain</h3>
  <div class="mahjong-guide-rich">{!! \App\Support\MahjongGuideHtml::textHtml($guide['instructions'], ! empty($guide['rich_text'])) !!}</div>
@endif

<h3>Skor</h3>
@include('partials.mahjong-guide-points')

@if ($guide['examples'])
  <h3>Contoh ubin</h3>
  @php($tiles = \App\Support\MahjongGuideHtml::tiles())
  @foreach ($guide['examples'] as $example)
    <div class="guide-example">
      @if ($example['caption'])
        <p class="example-caption mahjong-guide-text">{{ $example['caption'] }}</p>
      @endif
      <div class="guide-winning-hand">
        @foreach ($example['groups'] as $group)
          <div class="guide-tiles">
            @foreach ($group as $tile)
              <img class="guide-tile" data-mahjong-tile="{{ $tile }}"
                   src="{{ asset(\App\Support\MahjongGuideHtml::TILE_DIRECTORY.$tile.'.png') }}"
                   alt="{{ $tiles[$tile] }}" width="300" height="400" loading="lazy" decoding="async">
            @endforeach
          </div>
        @endforeach
      </div>
      @isset($example['points'])
        <p class="example-score mb-0">Poin susunan: {{ $example['points'] }}</p>
      @endisset
      @if ($summary = \App\Support\MahjongGuide::summary($example, $ruleset))
        <p class="example-score mb-0">{{ $summary }}</p>
      @endif
    </div>
  @endforeach
@endif
