<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\MejaBooking;
use App\Models\Member;
use App\Models\Rental;
use App\Models\User;
use App\Support\RentalMahjongScoring;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberTransactionsTest extends TestCase
{
    public function test_member_activation_and_transaction_history_respect_member_and_store_boundaries(): void
    {
        Storage::fake('local');
        DB::beginTransaction();
        try {
            $meja = Meja::query()->firstOrFail()->replicate();
            $meja->forceFill(['nama' => '__test_meja_member__', 'status' => 'active'])->save();
            $admin = new User(['role' => 'admin', 'id_toko' => 0]);

            $this->get(route('member.history'))->assertRedirect(route('member.login'));
            $this->actingAs($admin)->get(route('members.index'))->assertOk();
            $this->post(route('members.store'), [
                'nama' => 'Member A',
                'no_hp' => '0812-000-7721',
                'foto' => UploadedFile::fake()->image('member.png', 64, 64),
            ])
                ->assertSessionHas('member_activation_url');
            $token = basename(session('member_activation_url'));
            $member = Member::query()->where('no_hp', '+628120007721')->firstOrFail();
            $other = Member::query()->create(['nama' => 'Member B', 'no_hp' => '+628120007722']);

            Storage::disk('local')->assertExists($member->foto);
            $this->get(route('members.show', $member))->assertOk()
                ->assertViewHas('qrUrl', route('member.activation', $token))
                ->assertSeeInOrder(['data-bs-target="#memberQrModal"', 'id="memberQrModal"', 'data:image/svg+xml;base64,', 'Buka halaman aktivasi'], false)
                ->assertDontSee('action="'.route('members.photo.update', $member).'"', false)
                ->assertSee('Hubungkan transaksi lama')
                ->assertSee('action="'.route('members.rentals.store', $member).'"', false);
            $this->get(route('members.edit', $member))->assertOk()
                ->assertSee('Simpan profil')
                ->assertDontSee('Hubungkan transaksi lama');
            $this->patch(route('members.update', $member), [
                'nama' => 'Member A',
                'tgl_lahir' => '1990-01-01',
                'gender' => 'P',
            ])->assertRedirect(route('members.edit', $member));
            $this->assertSame('P', $member->fresh()->gender);
            $this->get(route('members.show', $other))->assertOk()
                ->assertSee('aria-label="Breadcrumb"', false)->assertSee('Detail member')
                ->assertSee('Menunggu aktivasi')->assertSee('Aktivasi akun member')
                ->assertDontSee('Masuk sebagai member')
                ->assertDontSee($token);
            $this->post(route('members.reset-access', $other), ['activate' => 1])
                ->assertRedirect(route('members.show', $other))->assertSessionHas('open_member_qr', true);
            $this->get(route('members.show', $other))->assertOk()
                ->assertSee('Buka halaman aktivasi')->assertSee('bootstrap.Modal.getOrCreateInstance');
            $this->get(route('members.photo', $member))->assertOk()
                ->assertHeader('Content-Type', 'image/png');
            $this->get(route('member.photo'))->assertNotFound();
            $oldPhoto = $member->foto;
            $this->patch(route('members.photo.update', $member), [
                'foto' => UploadedFile::fake()->image('updated.png', 96, 96),
            ])->assertSessionHas('success');
            Storage::disk('local')->assertMissing($oldPhoto);
            Storage::disk('local')->assertExists($member->fresh()->foto);

            $this->postJson(route('members.lookup'), ['no_hp' => '08120007721'])
                ->assertOk()->assertJsonPath('id', $member->id);
            $this->postJson(route('rental.bookings.store'), [
                'member_id' => $member->id,
                'id_meja' => $meja->id,
                'waktu_mulai' => now()->toDateTimeString(),
                'durasi_jam' => 1,
            ])->assertOk();
            $booking = MejaBooking::query()->where('member_id', $member->id)->sole();

            $id = $this->postJson(route('rental.bookings.check-in', $booking), ['tipe_customer' => 'non_member'])
                ->assertOk()->json('rental_id');
            $rental = Rental::query()->findOrFail($id);
            $this->assertSame($member->id, (int) $rental->member_id);
            $this->assertSame('Member A', $rental->nama_customer);
            $this->assertSame('member', $rental->tipe_customer);
            $session = RentalMahjongScoring::ensureScoreLink($rental)['session'];
            $session = RentalMahjongScoring::setPlayers($session, [
                ['seat' => 1, 'nama' => 'Pemain Uji'],
                ['seat' => 2, 'nama' => 'Budi'],
                ['seat' => 3, 'nama' => 'Citra'],
                ['seat' => 4, 'nama' => 'Dewi'],
            ]);
            $points = [
                ['seat' => 1, 'poin' => 24], ['seat' => 2, 'poin' => -8],
                ['seat' => 3, 'poin' => -8], ['seat' => 4, 'poin' => -8],
            ];
            RentalMahjongScoring::appendHand($session, $points);
            RentalMahjongScoring::appendHand($session, $points);
            RentalMahjongScoring::voidLastHand($session);
            RentalMahjongScoring::closeForRental($rental->id);
            $rental->update(['status' => 'completed', 'total_harga' => 75000]);

            $second = Rental::query()->create([
                'id_meja' => $meja->id,
                'member_id' => $other->id,
                'nama_customer' => 'Member B',
                'status' => 'completed',
                'waktu_start' => now(),
                'total_harga' => 25000,
            ]);

            $row = '<th scope="row">#'.$rental->id.'</th>';
            $otherRow = '<th scope="row">#'.$second->id.'</th>';
            $this->get(route('members.show', $member))->assertOk()->assertSee($row, false)->assertDontSee($otherRow, false)
                ->assertSee('1 ronde')->assertSee('Pemain Uji <strong>24</strong>', false)->assertSee('Pemenang');
            $this->get(route('members.show', $other))->assertOk()->assertDontSee('Pemain Uji');
            $this->actingAs(new User(['role' => 'kasir', 'id_toko' => $meja->id_toko]))
                ->get(route('members.show', $member))->assertOk()->assertSee($row, false);
            $this->actingAs(new User(['role' => 'kasir', 'id_toko' => ((int) $meja->id_toko) + 1000]))
                ->get(route('members.show', $member))->assertOk()->assertDontSee($row, false)->assertDontSee('Pemain Uji');

            $this->get(route('member.activation', $token))->assertOk()->assertSee('Gunakan 10–72 karakter.');
            $this->post(route('member.activate', $token), [
                'password' => 'pendek', 'password_confirmation' => 'beda',
            ])->assertRedirect(route('member.activation', $token))
                ->assertSessionHasErrors(['password', 'password_confirmation']);
            $this->get(route('member.activation', $token))->assertOk()
                ->assertSee('minimal 10 karakter')->assertSee('Kata sandi belum cocok.');
            $this->post(route('member.activate', $token), [
                'password' => 'test-member-password',
                'password_confirmation' => 'test-member-password',
            ])->assertRedirect(route('member.history'));
            $this->get(route('member.activation', $token))->assertNotFound();
            $this->get(route('member.photo'))->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get(route('member.history', ['member_id' => $other->id]))
                ->assertOk()->assertSee($row, false)->assertDontSee($otherRow, false)
                ->assertSee($member->no_hp)->assertSee('01/01/1990')->assertSee('Perempuan')
                ->assertSee('Member sejak')->assertSee('Aktif')->assertSee('Pemain Uji')
                ->assertSeeInOrder(['<nav class="public-navbar', 'Profil saya', 'action="'.route('member.logout').'"', 'Keluar', '</nav>'], false)
                ->assertDontSee($other->no_hp)->assertDontSee('Hubungkan transaksi lama');
            $this->actingAs($admin)->get(route('members.show', $member))->assertOk()
                ->assertViewHas('qrUrl', route('member.login'))
                ->assertSeeInOrder(['data-bs-target="#memberQrModal"', 'Masuk sebagai member', 'id="memberQrModal"',
                    'data:image/svg+xml;base64,', 'value="'.route('member.login').'"', 'id="memberQrCopy"', 'Buka halaman masuk'], false);
            $this->post(route('member.logout'))->assertRedirect(route('member.login'));
            $this->get(route('member.history'))->assertRedirect(route('member.login'));
            $this->post(route('member.authenticate'), [
                'no_hp' => '08120007721', 'password' => 'test-member-password',
            ])->assertRedirect(route('member.history'));
        } finally {
            DB::rollBack();
        }
    }
}
