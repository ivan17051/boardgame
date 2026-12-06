<details class="mb-2" id="{{ $paletteId }}">
    <summary>Palet ubin Mahjong</summary>
    @foreach ($tileGroups as $group => $tiles)
      <div class="mt-2">
        <div class="small fw-semibold mb-1">{{ $group }}</div>
        <div class="d-flex flex-wrap gap-1">
          @foreach ($tiles as $tile => $label)
            <button type="button" class="btn btn-light border p-1" title="{{ $label }}">
              <img class="guide-tile" data-mahjong-tile="{{ $tile }}" data-tile-code="{{ \App\Support\MahjongGuideHtml::tileCode($tile) }}"
                   src="{{ asset(\App\Support\MahjongGuideHtml::TILE_DIRECTORY.$tile.'.png') }}"
                   alt="{{ $label }}" width="300" height="400" draggable="false">
            </button>
          @endforeach
        </div>
      </div>
    @endforeach
  </details>