<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KasirMemberCheckinTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cashier_can_register_and_check_in_a_member_without_leaving_the_page(): void
    {
        $meja = Meja::firstOrFail()->replicate();
        $meja->forceFill(['nama' => '__test_meja_kasir_member__', 'status' => 'active'])->save();
        $this->actingAs(new User(['role' => 'kasir', 'id_toko' => $meja->id_toko]));
        $page = $this->get(route('rental.index'))->assertOk()
            ->assertSeeInOrder(['id="checkinModal"', 'data-required-member', 'Daftarkan member baru',
                'id="checkin_nama_customer"', 'id="addMemberModal"'], false);
        $this->assertSame(1, substr_count($page->getContent(), 'id="addMemberModal"'));
        $page->assertSeeInOrder(['id="memberQrModal"', 'Aktivasi akun member', 'id="memberQrImage"',
            'id="memberQrUrl"', 'id="memberQrCopy"', 'Buka halaman aktivasi'], false);

        $input = ['id_meja' => $meja->id, 'tipe_customer' => 'member', 'nama_customer' => 'Nama manual'];
        $this->postJson(route('rental.store'), $input)->assertStatus(422)->assertJsonValidationErrors('member_id');
        $new = ['nama' => 'Member Kasir', 'no_hp' => '0812000'.random_int(10000, 99999)];
        $response = $this->postJson(route('members.store'), $new)->assertCreated()
            ->assertJsonPath('nama', $new['nama'])->assertJsonStructure(['id', 'no_hp', 'activation_url']);
        $this->postJson(route('members.store'), $new)->assertStatus(422)->assertJsonValidationErrors('no_hp');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $response->json('activation_qr'));
        $this->get($response->json('activation_url'))->assertOk();
        $id = $response->json('id');
        $this->postJson(route('members.lookup'), ['no_hp' => $new['no_hp']])->assertOk()->assertJsonPath('id', $id);
        $checkin = $this->postJson(route('rental.store'), $input + ['member_id' => $id])->assertOk();
        $rental = Rental::findOrFail($checkin->json('rental_id'));
        $this->assertSame($new['nama'], $rental->nama_customer);
        $this->assertSame($id, (int) $rental->member_id);

        $page->assertDontSee('api.qrserver.com')->assertSee('r.body.score_qr');
        $score = $this->getJson(route('rental.score-link', $rental))->assertOk()
            ->assertJsonPath('score_url', $checkin->json('score_url'));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $score->json('score_qr'));
        $this->assertSame(\App\Support\QrCode::dataUri($checkin->json('score_url')), $score->json('score_qr'));
    }
}
