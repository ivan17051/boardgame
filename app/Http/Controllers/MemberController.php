<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Rental;
use App\Support\MemberPhoto;
use App\Support\MemberRental;
use App\Support\TokoScope;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $members = Member::query()->orderBy('nama')->orderBy('id')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama', 'like', '%'.$search.'%')->orWhere('no_hp', MemberRental::phone($search));
                });
            })->paginate(25)->withQueryString();

        return view('members.index', compact('members', 'search'));
    }

    public function store(Request $request)
    {
        $phone = $request->validateWithBag('createMember', ['no_hp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]+$/D']]);
        $request->merge(['no_hp' => MemberRental::phone($phone['no_hp'])]);
        $attributes = $request->validateWithBag('createMember', [
            'nama' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/D', 'unique:m_members,no_hp'],
            'tgl_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['nullable', 'in:L,P'],
            'foto' => array_merge(['nullable'], MemberPhoto::RULES),
        ]);
        $photo = isset($attributes['foto']) ? MemberPhoto::store($attributes['foto']) : null;
        unset($attributes['foto']);
        try {
            [$member, $url] = DB::transaction(function () use ($attributes, $photo) {
                $member = new Member($attributes);
                $member->foto = $photo;
                $member->save();

                return [$member, $this->activationUrl($member)];
            });
        } catch (\Throwable $error) {
            if ($photo) {
                MemberPhoto::delete($photo);
            }

            throw $error;
        }

        return redirect()->route('members.show', $member)->with([
            'member_activation_url' => $url,
            'member_activation_id' => $member->id,
        ]);
    }

    public function edit(Member $member)
    {
        return view('members.edit', compact('member'));
    }

    public function update(Request $request, Member $member)
    {
        $member->update($request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tgl_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['nullable', 'in:L,P'],
        ]));

        return redirect()->route('members.edit', $member)->with('success', 'Profil member diperbarui.');
    }

    public function photo(Member $member)
    {
        return MemberPhoto::response($member);
    }

    public function updatePhoto(Request $request, Member $member)
    {
        $photo = $request->validate(['foto' => array_merge(['required'], MemberPhoto::RULES)])['foto'];
        $path = MemberPhoto::store($photo);
        try {
            $previous = DB::transaction(function () use ($member, $path) {
                $locked = Member::query()->lockForUpdate()->findOrFail($member->id);
                $previous = $locked->foto;
                $locked->foto = $path;
                $locked->save();

                return $previous;
            });
        } catch (\Throwable $error) {
            MemberPhoto::delete($path);

            throw $error;
        }

        if ($previous) {
            MemberPhoto::delete($previous);
        }

        return back()->with('success', 'Foto member diperbarui.');
    }

    public function lookup(Request $request)
    {
        $phone = $request->validate(['no_hp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]+$/D']]);
        $member = Member::query()->where('no_hp', MemberRental::phone($phone['no_hp']))->firstOrFail(['id', 'nama', 'no_hp']);

        return response()->json($member);
    }

    public function show(Member $member)
    {
        $rentals = TokoScope::scopeRentals(Rental::query())
            ->where('member_id', $member->id)->where('status', 'completed')
            ->with('meja.toko')->orderByDesc('waktu_start')->orderByDesc('id')->paginate(25);

        $activationUrl = (int) session('member_activation_id') === $member->id
            ? session('member_activation_url') : null;
        $qrUrl = $activationUrl ?: route('member.login');
        $writer = new Writer(new ImageRenderer(new RendererStyle(224, 4), new SvgImageBackEnd()));
        $qrImage = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($qrUrl));

        return response()->view('members.show', compact('member', 'rentals', 'activationUrl', 'qrUrl', 'qrImage'))
            ->header('Cache-Control', 'no-store');
    }

    public function linkRental(Request $request, Member $member)
    {
        $id = $request->validate(['rental_id' => ['required', 'integer', 'min:1']])['rental_id'];
        DB::transaction(function () use ($member, $id) {
            $rental = TokoScope::scopeRentals(Rental::query())
                ->whereKey($id)->where('status', 'completed')->lockForUpdate()->first();
            if (! $rental || ($rental->member_id !== null && (int) $rental->member_id !== $member->id)) {
                throw ValidationException::withMessages(['rental_id' => 'Transaksi tidak ditemukan atau sudah terhubung ke member lain.']);
            }

            $rental->update(['member_id' => $member->id]);
        });

        return back()->with('success', 'Transaksi terhubung.');
    }

    public function resetAccess(Member $member)
    {
        return redirect()->route('members.show', $member)->with([
            'member_activation_url' => $this->activationUrl($member),
            'member_activation_id' => $member->id,
        ]);
    }

    private function activationUrl(Member $member): string
    {
        $token = Str::random(64);
        $member->forceFill([
            'activation_hash' => hash('sha256', $token),
            'activation_expires_at' => now()->addDay(),
        ])->save();

        return route('member.activation', $token);
    }
}
