<div class="mb-3" data-member-picker data-name="{{ $nameId }}" data-type="{{ $memberTypeId ?? '' }}" data-phone="{{ $phoneId ?? '' }}">
  <label class="form-label" for="{{ $pickerId }}-phone">Cari member (opsional)</label>
  <div class="input-group">
    <input id="{{ $pickerId }}-phone" class="form-control" type="tel" maxlength="30" data-member-search>
    <button class="btn btn-outline-secondary" type="button" data-member-find>Cari nomor HP</button>
    <button class="btn btn-outline-secondary" type="button" data-member-clear>Hapus pilihan</button>
  </div>
  <input type="hidden" id="{{ $pickerId }}" data-member-id>
  <p class="form-text mb-0" data-member-status role="status"></p>
  <a href="{{ route('members.index') }}" target="_blank" rel="noopener" class="small">Daftar dan tambah member</a>
</div>

@once
  @push('scripts')
    <script>
      document.querySelectorAll('[data-member-picker]').forEach(function (picker) {
        const name = document.getElementById(picker.dataset.name);
        const phone = document.getElementById(picker.dataset.phone);
        const memberType = document.getElementById(picker.dataset.type);
        const search = picker.querySelector('[data-member-search]');
        const field = picker.querySelector('[data-member-id]');
        const status = picker.querySelector('[data-member-status]');
        let version = 0;

        function setMember(member) {
          version += 1;
          field.value = member?.id || '';
          status.textContent = member ? 'Member dipilih: ' + member.nama : '';
          if (member) {
            name.value = member.nama;
            if (phone) phone.value = member.no_hp || '';
            if (memberType) {
              memberType.checked = true;
              memberType.dispatchEvent(new Event('change', { bubbles: true }));
            }
          }
        }

        picker.addEventListener('member-picker-reset', function (event) {
          search.value = '';
          setMember(event.detail || null);
        });

        picker.querySelector('[data-member-clear]').addEventListener('click', function () {
          search.value = '';
          setMember(null);
        });

        name.addEventListener('input', function () { setMember(null); });
        search.addEventListener('input', function () { version += 1; });

        async function findMember() {
          setMember(null);
          const current = version;
          status.textContent = 'Mencari member...';
          try {
            const response = await fetch(@json(route('members.lookup')), {
              method: 'POST',
              headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
              },
              body: JSON.stringify({ no_hp: search.value.trim() }),
            });
            if (current !== version) return;
            if (response.status === 404) throw new Error('Member tidak ditemukan.');
            if (!response.ok) throw new Error('Nomor HP tidak dapat dicari.');
            const member = await response.json();
            if (current === version) setMember(member);
          } catch (error) {
            if (current === version) status.textContent = error.message;
          }
        }

        picker.querySelector('[data-member-find]').addEventListener('click', findMember);
        search.addEventListener('keydown', function (event) {
          if (event.key === 'Enter') {
            event.preventDefault();
            findMember();
          }
        });
      });
    </script>
  @endpush
@endonce
