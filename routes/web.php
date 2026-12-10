<?php

use App\Http\Controllers\AdditionalItemController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashFlowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestRentalController;
use App\Http\Controllers\GuestRentalMahjongScoreController;
use App\Http\Controllers\ManualRentalController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\MejaBookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\PublicMahjongTournamentController;
use App\Http\Controllers\RentalPromoController;
use App\Http\Controllers\RentalHistoryController;
use App\Http\Controllers\TokoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MahjongRulesetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::middleware('guest')->group(function () {
//     Route::get('/login', [LoginController::class, 'create'])->name('login');
//     Route::post('/login', [LoginController::class, 'store'])
//         ->middleware('throttle:10,1')
//         ->name('login.store');
// });
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.store');

Route::view('/', 'public.home')->name('home');
Route::prefix('member')->name('member.')->group(function () {
    Route::get('/masuk', [MemberPortalController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [MemberPortalController::class, 'login'])->middleware('throttle:10,1')->name('authenticate');
    Route::get('/aktivasi/{token}', [MemberPortalController::class, 'activation'])
        ->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:30,1')->name('activation');
    Route::post('/aktivasi/{token}', [MemberPortalController::class, 'activate'])
        ->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:10,1')->name('activate');
    Route::get('/riwayat', [MemberPortalController::class, 'history'])->name('history');
    Route::get('/foto', [MemberPortalController::class, 'photo'])->name('photo');
    Route::post('/keluar', [MemberPortalController::class, 'logout'])->name('logout');
});
Route::redirect('/panduan/mahjong', '/turnamen/mahjong?tab=panduan')->name('public.mahjong-guide');
Route::post('/panduan/mahjong/{mahjongRuleset}/hitung', [MahjongRulesetController::class, 'calculate'])
    ->middleware('throttle:60,1')
    ->name('public.mahjong-rulesets.calculate');
Route::get('/turnamen/mahjong', [PublicMahjongTournamentController::class, 'index'])
    ->name('public.mahjong-tournaments');
Route::get('/turnamen/mahjong/{id}/daftar', [PublicMahjongTournamentController::class, 'showRegister'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.register');
Route::post('/turnamen/mahjong/{id}/daftar/cek', [PublicMahjongTournamentController::class, 'checkRegister'])
    ->whereNumber('id')
    ->middleware('throttle:20,1')
    ->name('public.mahjong-tournaments.register.check');
Route::get('/turnamen/mahjong/{id}/daftar/formulir', [PublicMahjongTournamentController::class, 'showRegisterForm'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.register.form');
Route::get('/turnamen/mahjong/{id}/daftar/status', [PublicMahjongTournamentController::class, 'showRegisterStatus'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.register.status');
Route::post('/turnamen/mahjong/{id}/daftar/bukti-bayar', [PublicMahjongTournamentController::class, 'uploadPaymentReceipt'])
    ->whereNumber('id')
    ->middleware('throttle:10,1')
    ->name('public.mahjong-tournaments.register.receipt');
Route::post('/turnamen/mahjong/{id}/daftar', [PublicMahjongTournamentController::class, 'submitRegister'])
    ->whereNumber('id')
    ->middleware('throttle:10,1')
    ->name('public.mahjong-tournaments.register.store');
Route::get('/turnamen/mahjong/{id}/peserta', [PublicMahjongTournamentController::class, 'participants'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.participants');
Route::get('/turnamen/mahjong/{id}/peringkat', [PublicMahjongTournamentController::class, 'standings'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.standings');
Route::get('/turnamen/mahjong/{id}/grup', [PublicMahjongTournamentController::class, 'groupsPage'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.groups');
Route::get('/turnamen/mahjong/{id}/grup/{grupId}', [PublicMahjongTournamentController::class, 'showGroup'])
    ->whereNumber('id')
    ->whereNumber('grupId')
    ->name('public.mahjong-tournaments.groups.show');
Route::post('/turnamen/mahjong/{id}/grup/{grupId}/poin', [PublicMahjongTournamentController::class, 'storeGroupPageScores'])
    ->whereNumber('id')
    ->whereNumber('grupId')
    ->middleware('throttle:30,1')
    ->name('public.mahjong-tournaments.groups.store');
Route::get('/turnamen/mahjong/{id}/juara', [PublicMahjongTournamentController::class, 'winners'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.winners');
Route::get('/turnamen/mahjong/{id}/poin', [PublicMahjongTournamentController::class, 'groups'])
    ->whereNumber('id')
    ->name('public.mahjong-tournaments.scores.groups');
Route::post('/turnamen/mahjong/{id}/poin', [PublicMahjongTournamentController::class, 'storeGroupScores'])
    ->whereNumber('id')
    ->middleware('throttle:30,1')
    ->name('public.mahjong-tournaments.scores.store');

Route::prefix('guest')->name('guest.')->group(function () {
    Route::get('/sewa', function () {
        if (auth()->check()) {
            return redirect()->route('rental.index');
        }

        return redirect()->route('home', request()->query());
    })->name('rental.index');
    Route::get('/sewa/active', [GuestRentalController::class, 'active'])->name('rental.active');
    Route::post('/sewa/start', [GuestRentalController::class, 'start'])
        ->middleware('throttle:30,1')
        ->name('rental.start');
    Route::get('/sewa/rental/{rental}/preview', [GuestRentalController::class, 'checkoutPreview'])->name('rental.checkout-preview');
    Route::post('/sewa/rental/{rental}/stop', [GuestRentalController::class, 'stop'])
        ->middleware('throttle:30,1')
        ->name('rental.stop');

    Route::get('/skor', [GuestRentalMahjongScoreController::class, 'index'])->name('mahjong-score.index');
    Route::get('/skor/api', [GuestRentalMahjongScoreController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('mahjong-score.show');
    Route::put('/skor/players', [GuestRentalMahjongScoreController::class, 'updatePlayers'])
        ->middleware('throttle:30,1')
        ->name('mahjong-score.players');
    Route::post('/skor/hands', [GuestRentalMahjongScoreController::class, 'storeHand'])
        ->middleware('throttle:60,1')
        ->name('mahjong-score.hands.store');
    Route::post('/skor/hands/void-last', [GuestRentalMahjongScoreController::class, 'voidLastHand'])
        ->middleware('throttle:30,1')
        ->name('mahjong-score.hands.void-last');
    Route::put('/skor/hands/{hand}', [GuestRentalMahjongScoreController::class, 'updateHand'])
        ->whereNumber('hand')
        ->middleware('throttle:60,1')
        ->name('mahjong-score.hands.update');
    Route::post('/skor/reset', [GuestRentalMahjongScoreController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('mahjong-score.reset');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::middleware('admin')->group(function () {
        Route::post('/mahjong-rulesets/preview-guide', [MahjongRulesetController::class, 'previewGuide'])
            ->name('mahjong-rulesets.preview-guide');
        Route::post('/mahjong-rulesets/preview-score', [MahjongRulesetController::class, 'previewScore'])
            ->name('mahjong-rulesets.preview-score');
        Route::post('/mahjong-rulesets/{mahjongRuleset}/duplicate', [MahjongRulesetController::class, 'duplicate'])
            ->name('mahjong-rulesets.duplicate');
        Route::resource('mahjong-rulesets', MahjongRulesetController::class)
            ->except('show')
            ->parameters(['mahjong-rulesets' => 'mahjongRuleset']);

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/toko', [TokoController::class, 'index'])->name('toko.index');
        Route::post('/toko', [TokoController::class, 'store'])->name('toko.store');
        Route::put('/toko/{toko}', [TokoController::class, 'update'])->name('toko.update');
        Route::delete('/toko/{toko}', [TokoController::class, 'destroy'])->name('toko.destroy');

        Route::get('/additional-items', [AdditionalItemController::class, 'index'])->name('additional-items.index');
        Route::post('/additional-items', [AdditionalItemController::class, 'store'])->name('additional-items.store');
        Route::put('/additional-items/{additionalItem}', [AdditionalItemController::class, 'update'])->name('additional-items.update');
        Route::delete('/additional-items/{additionalItem}', [AdditionalItemController::class, 'destroy'])->name('additional-items.destroy');

        Route::get('/rental-promos', [RentalPromoController::class, 'index'])->name('rental-promos.index');
        Route::post('/rental-promos', [RentalPromoController::class, 'store'])->name('rental-promos.store');
        Route::put('/rental-promos/{rentalPromo}', [RentalPromoController::class, 'update'])->name('rental-promos.update');
        Route::delete('/rental-promos/{rentalPromo}', [RentalPromoController::class, 'destroy'])->name('rental-promos.destroy');

        Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
        Route::get('/logs/{log}', [LogController::class, 'show'])->name('logs.show');
    });

    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::post('/members', [MemberController::class, 'store'])->name('members.store');
    Route::post('/members/lookup', [MemberController::class, 'lookup'])->middleware('throttle:60,1')->name('members.lookup');
    Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
    Route::get('/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
    Route::patch('/members/{member}', [MemberController::class, 'update'])->name('members.update');
    Route::get('/members/{member}/photo', [MemberController::class, 'photo'])->name('members.photo');
    Route::patch('/members/{member}/photo', [MemberController::class, 'updatePhoto'])->name('members.photo.update');
    Route::middleware('admin')->group(function () {
        Route::post('/members/{member}/reset-access', [MemberController::class, 'resetAccess'])->name('members.reset-access');
        Route::post('/members/{member}/rentals', [MemberController::class, 'linkRental'])->name('members.rentals.store');
    });

    Route::get('/sewa', [RentalController::class, 'index'])->name('rental.index');
    Route::post('/sewa', [RentalController::class, 'store'])->name('rental.store');
    Route::post('/sewa/bookings', [MejaBookingController::class, 'store'])->name('rental.bookings.store');
    Route::post('/sewa/bookings/{mejaBooking}/check-in', [MejaBookingController::class, 'checkIn'])->name('rental.bookings.check-in');
    Route::post('/sewa/bookings/{mejaBooking}/cancel', [MejaBookingController::class, 'cancel'])->name('rental.bookings.cancel');
    Route::post('/sewa/bookings/{mejaBooking}/no-show', [MejaBookingController::class, 'noShow'])->name('rental.bookings.no-show');
    Route::get('/sewa/manual', [ManualRentalController::class, 'index'])->name('rental.manual.index');
    Route::post('/sewa/manual', [ManualRentalController::class, 'store'])->name('rental.manual.store');
    Route::post('/additional-items/quick', [AdditionalItemController::class, 'quickStore'])
        ->name('additional-items.quick-store');
    Route::get('/sewa/riwayat', [RentalHistoryController::class, 'index'])->name('rental.history.index');
    Route::get('/sewa/riwayat/data', [RentalHistoryController::class, 'data'])->name('rental.history.data');
    Route::get('/sewa/riwayat/{rental}', [RentalHistoryController::class, 'show'])->name('rental.history.show');
    Route::put('/sewa/riwayat/{rental}', [RentalHistoryController::class, 'update'])->name('rental.history.update');
    Route::delete('/sewa/riwayat/{rental}', [RentalHistoryController::class, 'destroy'])
        ->middleware('admin')
        ->name('rental.history.destroy');
    Route::get('/sewa/{rental}/skor-link', [RentalController::class, 'scoreLink'])->name('rental.score-link');
    Route::get('/sewa/{rental}/invoice', [RentalController::class, 'invoice'])->name('rental.invoice');
    Route::get('/sewa/{rental}/bukti', [RentalController::class, 'showBukti'])->name('rental.bukti');
    Route::get('/sewa/{rental}/items', [RentalController::class, 'items'])->name('rental.items.index');
    Route::put('/sewa/{rental}/items', [RentalController::class, 'syncItems'])->name('rental.items.sync');
    Route::post('/sewa/{rental}/items/pay', [RentalController::class, 'payItems'])->name('rental.items.pay');
    Route::match(['get', 'post'], '/sewa/{rental}/checkout-preview', [RentalController::class, 'checkoutPreview'])->name('rental.checkout-preview');

    Route::post('/sewa/{rental}/checkout', [RentalController::class, 'checkout'])->name('rental.checkout');
    Route::delete('/sewa/{rental}/cancel', [RentalController::class, 'cancel'])->name('rental.cancel');
    Route::get('/cashflow/laporan', [CashFlowController::class, 'report'])->name('cashflow.report');
    Route::get('/cashflow/{cashFlow}/invoice', [CashFlowController::class, 'invoice'])->name('cashflow.invoice');
    Route::get('/cashflow', [CashFlowController::class, 'index'])->name('cashflow.index');
    Route::patch('/cashflow/{cashFlow}/metode-pembayaran', [CashFlowController::class, 'updatePaymentMethod'])->name('cashflow.update-metode-pembayaran');
    Route::get('/cashflow/{cashFlow}/bukti', [CashFlowController::class, 'showBukti'])->name('cashflow.bukti');
    Route::post('/cashflow/{cashFlow}/bukti', [CashFlowController::class, 'uploadBukti'])->name('cashflow.upload-bukti');
});
