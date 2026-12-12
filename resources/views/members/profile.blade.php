<div class="fs-1 mb-3">
  @include('members.avatar', ['size' => 112, 'photoUrl' => $photoUrl])
</div>
<h2 class="h4 text-break mb-1">{{ $member->nama }}</h2>
<p class="text-body-secondary text-break">{{ $member->no_hp }}</p>
<dl class="text-start mb-0">
  <dt class="small text-body-secondary">Tanggal lahir</dt>
  <dd>{{ optional($member->tgl_lahir)->format('d/m/Y') ?? '—' }}</dd>
  <dt class="small text-body-secondary">Jenis kelamin</dt>
  <dd>{{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$member->gender] ?? '—' }}</dd>
  <dt class="small text-body-secondary">Member sejak</dt>
  <dd>{{ optional($member->created_at)->format('d/m/Y') ?? '-' }}</dd>
  <dt class="small text-body-secondary">Status akun</dt>
  <dd class="mb-0">
    <span class="badge {{ $member->password ? 'bg-success' : 'bg-warning text-dark' }}">
      {{ $member->password ? 'Aktif' : 'Menunggu aktivasi' }}
    </span>
  </dd>
</dl>
