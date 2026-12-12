<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\User;
use App\Support\MemberRental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $request->session()->forget('login_choice');
        // Support older member forms that still submit no_hp.
        $request->merge(['username' => $request->input('username', $request->input('no_hp'))]);
        $input = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $name = $input['username'];
        $password = $input['password'];
        $remember = $request->boolean('remember');
        $web = Auth::guard('web');
        $members = Auth::guard('member');
        $staff = $web->validate($input + ['is_active' => true]) ? $web->getLastAttempted() : null;
        $member = null;
        if (strlen($name) <= 30 && preg_match('/^\+?[0-9 ().-]+$/D', $name)
            && preg_match('/[0-9]/', $name) && mb_strlen($password) <= 72) {
            $phone = MemberRental::phone($name);
            if ($phone !== '' && $members->validate(['no_hp' => $phone, 'password' => $password])) {
                $member = $members->getLastAttempted();
            }
        }

        if ($staff && $member) {
            $request->session()->regenerate();
            $challenge = Str::random(40);
            $request->session()->put('login_choice', [
                'challenge' => $challenge,
                'expires' => now()->addMinutes(2)->timestamp,
                'remember' => $remember,
                'staff' => $this->snapshot($staff),
                'member' => $this->snapshot($member),
            ]);

            return response()->view('auth.login', compact('challenge'))->header('Cache-Control', 'no-store');
        }

        if (! $staff && ! $member) {
            throw ValidationException::withMessages([
                'username' => 'Username, nomor HP, atau kata sandi tidak sesuai, atau akun tidak aktif.',
            ])->redirectTo(route('login'));
        }

        return $this->signIn($request, $staff ?? $member, $remember);
    }

    private function snapshot($account): array
    {
        return [
            'id' => $account->getKey(),
            'identifier' => $account instanceof Member ? $account->no_hp : $account->username,
            'version' => hash('sha256', $account->getAuthPassword()),
        ];
    }

    public function choose(Request $request)
    {
        $choice = $request->session()->pull('login_choice');
        $type = $request->input('account');
        if ($choice && $choice['expires'] > now()->timestamp
            && $choice['challenge'] === $request->input('challenge')
            && in_array($type, ['member', 'staff'], true)) {
            $query = $type === 'member' ? Member::query() : User::where('is_active', true);
            $account = $query->find($choice[$type]['id']);
            if ($account && $this->snapshot($account) === $choice[$type]) {
                return $this->signIn($request, $account, $choice['remember']);
            }
        }

        return redirect()->route('login')->withErrors(['username' => 'Pilihan akun tidak berlaku. Silakan masuk kembali.']);
    }

    private function signIn(Request $request, $account, bool $remember)
    {
        $request->session()->regenerate();
        if ($account instanceof Member) {
            Auth::guard('web')->logout();
            $request->session()->forget('url.intended');
            Auth::guard('member')->login($account);
            $request->session()->put('member_password_version', $account->passwordVersion());

            return redirect()->route('member.history');
        }

        Auth::guard('member')->logout();
        $request->session()->forget('member_password_version');
        Auth::guard('web')->login($account, $remember);

        return redirect()->intended(route('rental.index'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
