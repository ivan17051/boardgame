<div class="mb-3" data-member-picker data-name="{{ $nameId }}" data-type="{{ $memberTypeId ?? '' }}" data-phone="{{ $phoneId ?? '' }}">
  <label class="form-label" for="{{ $pickerId }}-phone" @if($requireMember ?? false) data-required-member @endif>Cari member{{ ($requireMember ?? false) ? '' : ' (opsional)' }}</label>
  <div class="input-group">
    <input id="{{ $pickerId }}-phone" class="form-control" type="tel" maxlength="30" placeholder="Nomor HP" autocomplete="off" data-member-search>
    <button class="btn btn-outline-secondary" type="button" data-member-find>Cari nomor HP</button>
    <button class="btn btn-outline-secondary" type="button" data-member-clear>Hapus pilihan</button>
  </div>
  <input type="hidden" id="{{ $pickerId }}" data-member-id>
  <p class="form-text mb-0" data-member-status role="status"></p>
  @if ($inlineCreate ?? false)
    <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-member-create>
      <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Daftarkan member baru
    </button>
  @else
    <a href="{{ route('members.index') }}" target="_blank" rel="noopener" class="small">Daftar dan tambah member</a>
  @endif
</div>

@once
  @push('scripts')
    <script>
      document.querySelectorAll('[data-member-picker]').forEach(function (picker) {
        const name = document.getElementById(picker.dataset.name);
        const phone = document.getElementById(picker.dataset.phone);
        const memberType = document.getElementById(picker.dataset.type);
        const required = picker.querySelector('[data-required-member]') !== null;
        const search = picker.querySelector('[data-member-search]');
        const field = picker.querySelector('[data-member-id]');
        const status = picker.querySelector('[data-member-status]');
        let version = 0;

        function syncType() {
          if (!required) return;
          picker.hidden = !memberType.checked;
          name.readOnly = memberType.checked;
          name.placeholder = memberType.checked ? 'Nama otomatis dari data member' : '';
        }

        function setMember(member) {
          version += 1;
          field.value = member?.id || '';
          status.textContent = member && !required ? 'Member dipilih: ' + member.nama : '';
          if (!member && required && memberType.checked) name.value = '';
          if (member) {
            search.value = member.no_hp || '';
            name.value = member.nama;
            if (phone) phone.value = member.no_hp || '';
            if (memberType && !memberType.checked) {
              memberType.checked = true;
              memberType.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (member.activation_url && member.activation_qr) {
              const button = document.createElement('button');
              button.type = 'button';
              button.className = 'btn btn-sm btn-outline-primary mt-2';
              button.innerHTML = '<i class="bi bi-qr-code me-1" aria-hidden="true"></i>Aktivasi akun member';
              button.addEventListener('click', function () {
                const modal = document.getElementById('memberQrModal');
                const image = modal.querySelector('#memberQrImage');
                const input = modal.querySelector('#memberQrUrl');
                const open = modal.querySelector('#memberQrOpen');
                modal.querySelector('#memberQrName').textContent = member.nama;
                image.src = member.activation_qr;
                input.value = member.activation_url;
                open.href = member.activation_url;
                showChildModal(modal, function () {
                  image.removeAttribute('src');
                  input.value = '';
                  open.removeAttribute('href');
                });
              });
              status.append(button);
            }
          }
          syncType();
        }

        if (required) {
          syncType();
          memberType.form.querySelectorAll('input[name="tipe_customer"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
              if (!memberType.checked || !field.value) {
                search.value = '';
                name.value = '';
                setMember(null);
              }
              syncType();
            });
          });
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
        search.addEventListener('input', function () {
          if (field.value && phone) name.value = phone.value = '';
          setMember(null);
        });

        function showChildModal(modal, onClose) {
          const parent = picker.closest('.modal');
          parent.addEventListener('hidden.bs.modal', function () {
            bootstrap.Modal.getOrCreateInstance(modal).show();
          }, { once: true });
          modal.addEventListener('hidden.bs.modal', function () {
            onClose();
            bootstrap.Modal.getOrCreateInstance(parent).show();
          }, { once: true });
          bootstrap.Modal.getOrCreateInstance(parent).hide();
        }

        picker.querySelector('[data-member-create]')?.addEventListener('click', function () {
          version += 1;
          const modal = document.getElementById('addMemberModal');
          const form = modal.querySelector('form');
          form.reset();
          form.querySelector('[name="no_hp"]').value = search.value.trim();
          modal.querySelector('[data-create-error]').hidden = true;
          const created = event => setMember(event.detail);
          form.addEventListener('member-created', created);
          showChildModal(modal, () => form.removeEventListener('member-created', created));
        });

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
