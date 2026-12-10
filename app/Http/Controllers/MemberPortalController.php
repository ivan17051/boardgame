<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Support\MemberPhoto;
use App\Support\MemberRental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MemberPortalController extends Controller
{
    public function loginForm(Request $request)
    {
        return $this->current($request) ? redirect()->route('member.history') : view('members.login');
    }

    public function login(Request $request)
    {
        $input = $request->validate([
            'no_hp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]+$/D'],
            'password' => ['required', 'string', 'max:72'],
        ]);

        $guard = Auth::guard('member');
        if (! $guard->attempt(['no_hp' => MemberRental::phone($input['no_hp']), 'password' => $input['password']])) {
            throw ValidationException::withMessages(['no_hp' => 'Nomor HP atau kata sandi tidak sesuai.']);
        }

        return $this->startSession($request, $guard->user());
    }

    public function activation(string $token)
    {
        $this->activationQuery($token)->firstOrFail();

        return response()->view('members.login', ['token' => $token])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function activate(Request $request, string $token)
    {
        $input = $request->validate(['password' => ['required', 'string', 'min:10', 'max:72', 'confirmed']]);
        $member = DB::transaction(function () use ($input, $token) {
            $member = $this->activationQuery($token)->lockForUpdate()->firstOrFail();
            $member->forceFill([
                'password' => Hash::make($input['password']),
                'activation_hash' => null,
                'activation_expires_at' => null,
            ])->save();

            return $member;
        });

        Auth::guard('member')->login($member);

        return $this->startSession($request, $member);
    }

    public function history(Request $request)
    {
        $member = $this->current($request);
        if (! $member) {
            return redirect()->route('member.login');
        }

        $rentals = $member->rentals()->where('status', 'completed')->with('meja.toko')
            ->orderByDesc('waktu_start')->orderByDesc('id')->paginate(25);

        return response()->view('members.history', compact('member', 'rentals'))->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request)
    {
        $member = $this->current($request);
        abort_unless($member, 404);

        return MemberPhoto::response($member);
    }

    public function logout(Request $request)
    {
        Auth::guard('member')->logout();
        $request->session()->forget('member_password_version');
        $request->session()->regenerate();

        return redirect()->route('member.login');
    }

    private function current(Request $request): ?Member
    {
        $guard = Auth::guard('member');
        $member = $guard->user();
        if ($member && $request->session()->get('member_password_version') !== $this->passwordVersion($member)) {
            $guard->logout();

            return null;
        }

        return $member;
    }

    private function startSession(Request $request, Member $member)
    {
        $request->session()->regenerate();
        $request->session()->put('member_password_version', $this->passwordVersion($member));

        return redirect()->route('member.history');
    }

    private function passwordVersion(Member $member): string
    {
        return hash('sha256', (string) $member->getAuthPassword());
    }

    private function activationQuery(string $token)
    {
        return Member::query()->where('activation_hash', hash('sha256', $token))
            ->where('activation_expires_at', '>', now());
    }
}
