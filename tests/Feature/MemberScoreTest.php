<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Member;
use App\Models\Rental;
use App\Support\RentalMahjongScoring;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberScoreTest extends TestCase
{
    use DatabaseTransactions;

    private function asMember(Member $member)
    {
        return $this->actingAs($member, 'member')
            ->withSession(['member_password_version' => $member->passwordVersion()]);
    }

    private function makeMember(int $seat): Member
    {
        return Member::forceCreate([
            'nama' => 'Test Seat '.$seat,
            'no_hp' => '+628'.random_int(100000000, 999999999),
            'password' => Hash::make('member-test-password'),
        ]);
    }

    private function makeRental(Member $member): Rental
    {
        $rental = Rental::create([
            'id_meja' => Meja::firstOrFail()->id, 'member_id' => $member->id,
            'nama_customer' => $member->nama, 'waktu_start' => now(), 'status' => 'active',
        ]);
        RentalMahjongScoring::ensureScoreLink($rental);

        return $rental;
    }

    public function test_four_verified_players_share_scores_but_only_renter_receives_transaction(): void
    {
        $this->postJson(route('member.score-code'))->assertUnauthorized();
        $members = $players = [];
        foreach (range(1, 4) as $seat) {
            $member = $members[$seat] = $this->makeMember($seat);
            $code = $this->asMember($member)->postJson(route('member.score-code'))->assertOk()->json('code');
            $players[] = ['seat' => $seat, 'phone' => '0'.substr($member->no_hp, 3), 'code' => $code];
        }
        $rental = $this->makeRental($members[1]);
        $url = '/guest/skor/players?token='.$rental->mahjongSession->access_token;
        $duplicate = $players;
        $duplicate[3]['phone'] = $members[1]->no_hp;
        $this->putJson($url, ['players' => $duplicate])->assertStatus(422);
        $invalid = $players;
        $invalid[3]['code'] = '00000000';
        $this->putJson($url, ['players' => $invalid])->assertStatus(422);
        $this->putJson($url, ['players' => $players])->assertOk()
            ->assertJsonPath('data.players.3.nama', 'Test Seat 4')
            ->assertJsonPath('data.players.3.is_member', true)
            ->assertDontSee('member_id')->assertDontSee($players[0]['code']);
        $second = $this->makeRental($members[1]);
        $this->putJson('/guest/skor/players?token='.$second->mahjongSession->access_token, ['players' => $players])
            ->assertStatus(422);
        RentalMahjongScoring::appendHand($rental->mahjongSession, [
            ['seat' => 1, 'poin' => 24], ['seat' => 2, 'poin' => -8],
            ['seat' => 3, 'poin' => -8], ['seat' => 4, 'poin' => -8],
        ]);
        $this->asMember($members[2])->get(route('member.history'))->assertDontSee('Test Seat 1');
        RentalMahjongScoring::closeForRental($rental->id);
        $rental->update(['status' => 'completed']);
        foreach ($members as $seat => $member) {
            $this->asMember($member)->get(route('member.history'))->assertOk()
                ->assertViewHas('scores', fn ($scores) => $scores->sole()['memberSeat'] === $seat)
                ->assertViewHas('rentals', fn ($rentals) => $rentals->total() === ($seat === 1 ? 1 : 0))
                ->assertSee('bg-success text-white">Test Seat '.$seat, false);
        }
    }

    public function test_mixed_table_requires_fresh_code_and_rejects_direct_member_ids(): void
    {
        $renter = $this->makeMember(1);
        $member = $this->makeMember(2);
        $rental = $this->makeRental($renter);
        $url = '/guest/skor/players?token='.$rental->mahjongSession->access_token;
        $players = [['nama' => 'Guest A'], ['nama' => 'Guest B'], ['nama' => 'Guest C'], ['nama' => 'Fake', 'member_id' => $member->id]];
        $this->putJson($url, ['players' => $players])->assertStatus(422);
        $players[3] = ['phone' => $member->no_hp, 'code' => $this->asMember($member)->postJson(route('member.score-code'))->json('code')];
        $this->travel(11)->minutes();
        $this->putJson($url, ['players' => $players])->assertStatus(422);
        $players[3]['code'] = $this->postJson(route('member.score-code'))->assertOk()->json('code');
        $this->putJson($url, ['players' => $players])->assertOk()
            ->assertJsonPath('data.players.0.is_member', false)->assertJsonPath('data.players.3.is_member', true);
    }
}
