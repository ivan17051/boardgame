<?php

namespace App\Support;

use App\Models\Member;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Builder;

class MemberHistory
{
    public static function forMember(Member $member, Builder $query): array
    {
        $history = $query
            ->where('status', 'completed')
            ->with('meja.toko')->orderByDesc('waktu_start')->orderByDesc('id');
        $rentals = (clone $history)->where('member_id', $member->id)
            ->paginate(25)->appends(request()->only('scores_page'));
        $scores = $history->where(function ($matches) use ($member) {
            $matches->whereHas('mahjongSession.players', fn ($players) => $players->where('member_id', $member->id))
                // Preserve rental-based history for tables without any linked seats.
                ->orWhere(function ($legacy) use ($member) {
                    $legacy->where('member_id', $member->id)
                        ->whereDoesntHave('mahjongSession.players', fn ($players) => $players->whereNotNull('member_id'));
                });
        })->whereHas('mahjongSession.hands', fn ($hands) => $hands->whereNull('voided_at'))
            ->with(['mahjongSession.players', 'mahjongSession.hands' => fn ($hands) => $hands
                ->whereNull('voided_at')->with('scores')])
            ->paginate(5, ['*'], 'scores_page')->appends(request()->only('page'))->fragment('score-history')
            ->through(function (Rental $rental) use ($member) {
                $session = $rental->mahjongSession;
                $session->setRelation('rental', $rental);

                return RentalMahjongScoring::payload($session) + [
                    'date' => $rental->waktu_end ?? $rental->waktu_start,
                    'memberSeat' => optional($session->players->firstWhere('member_id', $member->id))->seat,
                ];
            });

        return [$rentals, $scores];
    }
}
