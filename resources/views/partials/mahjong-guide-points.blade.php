<div class="table-responsive" data-guide-points-table>
  <table class="table table-sm table-bordered guide-table">
    <caption class="caption-top">Nilai set, bonus, dan pembayaran</caption>
    <thead><tr><th scope="col">Aturan</th><th scope="col">Nilai</th></tr></thead>
    <tbody>
      @foreach (\App\Support\MahjongHandCalculator::LABELS as $key => $label)
        <tr><th scope="row">{{ $label }}</th><td data-point="{{ $key }}">{{ $ruleset->points[$key] ?? 0 }}</td></tr>
      @endforeach
      <tr><th scope="row">Pengali Ron</th><td data-multiplier="ron_multiplier">{{ $ruleset->ron_multiplier }}</td></tr>
      <tr><th scope="row">Pengali Tsumo per lawan</th><td data-multiplier="tsumo_multiplier">{{ $ruleset->tsumo_multiplier }}</td></tr>
    </tbody>
  </table>
</div>
