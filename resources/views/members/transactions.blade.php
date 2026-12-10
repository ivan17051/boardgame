<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead>
      <tr><th scope="col">Transaksi</th><th scope="col">Tanggal</th><th scope="col">Meja / Toko</th>
        <th scope="col" class="text-end">Sewa</th><th scope="col" class="text-end">Tambahan</th>
        <th scope="col" class="text-end">Total</th></tr>
    </thead>
    <tbody>
      @forelse ($rentals as $rental)
        <tr>
          <th scope="row">#{{ $rental->id }}</th>
          <td>{{ optional($rental->waktu_end ?? $rental->waktu_start)->format('d/m/Y H:i') }}</td>
          <td>{{ optional($rental->meja)->nama ?? '—' }} / {{ optional(optional($rental->meja)->toko)->nama ?? '—' }}</td>
          <td class="text-end">Rp {{ number_format($rental->total_harga_sewa ?? 0, 0, ',', '.') }}</td>
          <td class="text-end">Rp {{ number_format($rental->total_harga_additional ?? 0, 0, ',', '.') }}</td>
          <td class="text-end">Rp {{ number_format($rental->total_harga ?? $rental->total ?? 0, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-secondary text-center">Belum ada transaksi selesai.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $rentals->links('pagination::bootstrap-4') }}
