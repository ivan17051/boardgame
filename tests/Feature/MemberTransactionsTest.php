<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\MejaBooking;
use App\Models\Member;
use App\Models\Rental;
use App\Models\User;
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
                ->assertSee('data:image/svg+xml;base64,', false)
                ->assertDontSee('action="'.route('members.photo.update', $member).'"', false)
                ->assertDontSee('Hubungkan transaksi lama');
            $this->get(route('members.edit', $member))->assertOk()
                ->assertSee('Simpan profil')
                ->assertSee('Hubungkan transaksi lama');
            $this->patch(route('members.update', $member), [
                'nama' => 'Member A',
                'tgl_lahir' => '1990-01-01',
                'gender' => 'P',
            ])->assertRedirect(route('members.edit', $member));
            $this->assertSame('P', $member->fresh()->gender);
            $this->get(route('members.show', $other))->assertOk()
                ->assertViewHas('qrUrl', route('member.login'))
                ->assertDontSee($token);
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
            $this->get(route('members.show', $member))->assertOk()->assertSee($row, false)->assertDontSee($otherRow, false);
            $this->actingAs(new User(['role' => 'kasir', 'id_toko' => $meja->id_toko]))
                ->get(route('members.show', $member))->assertOk()->assertSee($row, false);
            $this->actingAs(new User(['role' => 'kasir', 'id_toko' => ((int) $meja->id_toko) + 1000]))
                ->get(route('members.show', $member))->assertOk()->assertDontSee($row, false);

            $this->post(route('member.activate', $token), [
                'password' => 'test-member-password',
                'password_confirmation' => 'test-member-password',
            ])->assertRedirect(route('member.history'));
            $this->get(route('member.activation', $token))->assertNotFound();
            $this->get(route('member.photo'))->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get(route('member.history', ['member_id' => $other->id]))
                ->assertOk()->assertSee($row, false)->assertDontSee($otherRow, false);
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
