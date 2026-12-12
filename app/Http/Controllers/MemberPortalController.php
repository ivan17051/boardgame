<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Rental;
use App\Support\MemberHistory;
use App\Support\MemberPhoto;
use App\Support\MemberRental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MemberPortalController extends Controller
{
    public function loginForm(Request $request)
    {
        return $this->current($request) ? redirect()->route('member.history') : redirect()->route('login');
    }

    public function activation(string $token)
    {
        $this->activationQuery($token)->firstOrFail();

        return response()->view('members.login', ['token' => $token])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function activate(Request $request, string $token)
    {
        $validator = Validator::make($request->all(), [
            'password' => ['bail', 'required', 'string', 'min:10', 'max:72'],
            'password_confirmation' => ['bail', 'required', 'same:password'],
        ], [
            'password.required' => 'Masukkan kata sandi.',
            'password.min' => 'Kata sandi harus terdiri dari minimal 10 karakter.',
            'password.max' => 'Kata sandi maksimal 72 karakter.',
            'password_confirmation.required' => 'Ulangi kata sandi untuk konfirmasi.',
            'password_confirmation.same' => 'Kata sandi belum cocok. Ketik ulang kata sandi yang sama.',
        ]);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route('member.activation', $token));
        }
        $input = $validator->validated();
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

        [$rentals, $scores] = MemberHistory::forMember($member, Rental::query());

        return response()->view('members.history', compact('member', 'rentals', 'scores'))->header('Cache-Control', 'no-store');
    }

    public function scoreCode(Request $request)
    {
        $member = $this->current($request);
        abort_unless($member, 401);
        $code = (string) random_int(10000000, 99999999);
        $member->forceFill([
            'score_code_hash' => $member->scoreCodeHash($code),
            'score_code_expires_at' => now()->addMinutes(10),
        ])->save();

        return response()->json(['code' => $code])->header('Cache-Control', 'no-store');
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
        if ($member && $request->session()->get('member_password_version') !== $member->passwordVersion()) {
            $guard->logout();

            return null;
        }

        return $member;
    }

    private function startSession(Request $request, Member $member)
    {
        $request->session()->regenerate();
        $request->session()->put('member_password_version', $member->passwordVersion());

        return redirect()->route('member.history');
    }

    private function activationQuery(string $token)
    {
        return Member::query()->where('activation_hash', hash('sha256', $token))
            ->where('activation_expires_at', '>', now());
    }
}
