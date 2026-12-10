@if ($member->foto)
  <img src="{{ $photoUrl }}" width="{{ $size }}" height="{{ $size }}" alt="Foto {{ $member->nama }}"
       class="rounded-circle border flex-shrink-0" style="object-fit: cover" loading="lazy">
@else
  <span class="rounded-circle border bg-light text-secondary d-inline-flex align-items-center justify-content-center flex-shrink-0"
        style="width: {{ $size }}px; height: {{ $size }}px" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
@endif
