<div class="card mt-3" id="score-history">
  <div class="card-body">
    <h2 class="h5 mb-3">Riwayat skor Mahjong</h2>
    @forelse ($scores as $game)
      <details class="border rounded mb-2">
        <summary class="p-3">
          <strong>Transaksi #{{ $game['rental']['id'] }}</strong>
          <span class="ms-2">{{ optional($game['date'])->format('d/m/Y H:i') }}</span>
          <span class="text-secondary ms-2">{{ $game['rental']['nama_meja'] }} / {{ $game['rental']['nama_toko'] }}</span>
          <span class="badge text-bg-secondary">{{ count($game['hands']) }} ronde</span>
          @if (!$game['memberSeat'])
            <span class="badge text-bg-light">Skor meja sewaan</span>
          @endif
          <span class="d-flex flex-wrap gap-3 mt-2">
            @foreach ($game['players'] as $player)
              <span @class(['rounded px-2 bg-success text-white' => $player['seat'] === $game['memberSeat']])>{{ $player['nama'] }} <strong>{{ $player['total'] }}</strong></span>
            @endforeach
          </span>
        </summary>
        <div class="table-responsive">
          <table class="table table-striped text-center mb-0">
            <thead>
              <tr>
                <th scope="col">Ronde</th>
                @foreach ($game['players'] as $player)
                  <th scope="col" @class(['table-success' => $player['seat'] === $game['memberSeat']])>{{ $player['nama'] }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody>
              @foreach (array_reverse($game['hands']) as $hand)
                <tr>
                  <th scope="row">{{ $hand['hand_no'] }}</th>
                  @foreach ($hand['scores'] as $score)
                    <td @class(['table-success' => $score['seat'] === $game['memberSeat']])>
                      @if ($score['seat'] === $hand['winner_seat'])
                        <i class="bi bi-trophy-fill text-warning" aria-hidden="true"></i>
                        <span class="visually-hidden">Pemenang</span>
                      @endif
                      {{ $score['poin'] ?? '—' }}
                    </td>
                  @endforeach
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </details>
    @empty
      <p class="text-secondary mb-0">Belum ada skor Mahjong untuk transaksi selesai.</p>
    @endforelse
    {{ $scores->links('pagination::bootstrap-4') }}
  </div>
</div>
