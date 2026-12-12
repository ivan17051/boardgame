<div class="modal fade" id="memberQrModal" tabindex="-1" aria-labelledby="memberQrTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5" id="memberQrTitle">{{ $qrTitle }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-center">
        <p id="memberQrName" class="small text-secondary text-break">{{ $qrName }}</p>
        <img id="memberQrImage" @if ($qrImage) src="{{ $qrImage }}" @endif width="224" height="224" class="img-fluid mb-3" alt="Kode QR {{ $qrTitle }}">
        <div class="input-group input-group-sm mb-2">
          <input type="text" class="form-control" id="memberQrUrl" value="{{ $qrUrl }}" aria-label="Tautan member" readonly>
          <button type="button" class="btn btn-outline-secondary" id="memberQrCopy" title="Salin tautan" aria-label="Salin tautan">
            <i class="bi bi-clipboard" aria-hidden="true"></i>
          </button>
        </div>
        <div class="small mb-2" role="status" id="memberQrStatus"></div>
        <a id="memberQrOpen" class="btn btn-sm btn-success w-100" @if ($qrUrl) href="{{ $qrUrl }}" @endif target="_blank" rel="noopener noreferrer">
          {{ $isActivation ? 'Buka halaman aktivasi' : 'Buka halaman masuk' }}
        </a>
        <p class="small text-secondary mt-2 mb-0">
          {{ $isActivation ? 'Bagikan kode atau tautan ini hanya kepada member. Berlaku 24 jam dan dapat digunakan sekali.' : 'Pindai kode QR atau buka tautan untuk masuk dan melihat riwayat transaksi.' }}
        </p>
      </div>
    </div>
  </div>
</div>
@push('scripts')
<script>
  (() => {
    const input = document.getElementById('memberQrUrl');
    const status = document.getElementById('memberQrStatus');
    document.getElementById('memberQrCopy').addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(input.value);
      } catch {
        input.focus();
        input.select();
        status.textContent = 'Salin tautan yang sudah dipilih secara manual.';
        if (!document.execCommand?.('copy')) return;
      }
      status.textContent = 'Tautan disalin.';
    });
    document.getElementById('memberQrModal').addEventListener('hidden.bs.modal', () => {
      status.textContent = '';
    });
    @if ($openQr)
      bootstrap.Modal.getOrCreateInstance(document.getElementById('memberQrModal')).show();
    @endif
  })();
</script>
@endpush
