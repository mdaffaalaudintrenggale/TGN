<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\CopyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\TicketCancellationController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FaviconController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GpxController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\AuthController as MemberAuthController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\ProfileController as MemberProfileController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/favicon', FaviconController::class)->name('favicon');
Route::get('/rute-beranda.gpx', [GpxController::class, 'home'])->name('home.gpx');

Route::get('/event', [EventController::class, 'index'])->name('events.index');
Route::get('/event/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/event/{slug}/gpx', [GpxController::class, 'download'])->name('events.gpx');
Route::get('/event/{slug}/daftar', [RegistrationController::class, 'create'])->name('registrations.create');
Route::post('/event/{slug}/daftar', [RegistrationController::class, 'store'])
    ->middleware('throttle:registrations')
    ->name('registrations.store');
Route::get('/tiket/{code}', [RegistrationController::class, 'ticket'])->name('registrations.ticket');
Route::get('/pembayaran/{code}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/pembayaran/webhook/midtrans', [PaymentController::class, 'midtransWebhook'])
    ->name('payment.midtrans.webhook');
Route::post('/pembayaran/{code}/bukti', [PaymentController::class, 'submitProof'])
    ->middleware('throttle:registrations')
    ->name('payment.proof');
Route::post('/pembayaran/{code}/midtrans', [PaymentController::class, 'payWithMidtrans'])
    ->middleware('throttle:registrations')
    ->name('payment.midtrans');

Route::get('/galeri', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/tentang', [PageController::class, 'about'])->name('about');

Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])
    ->middleware('throttle:admin-login')
    ->name('login.store');
Route::get('/masuk/mfa', [AuthController::class, 'showMfaChallenge'])->name('login.mfa');
Route::post('/masuk/mfa', [AuthController::class, 'verifyMfaChallenge'])
    ->middleware('throttle:admin-mfa')
    ->name('login.mfa.verify');
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::prefix('panel')->name('member.')->group(function (): void {
    Route::get('masuk', [MemberAuthController::class, 'showLogin'])->name('login');
    Route::post('masuk', [MemberAuthController::class, 'login'])
        ->middleware('throttle:member-login')
        ->name('login.store');
    Route::get('daftar', [MemberAuthController::class, 'showRegister'])->name('register');
    Route::post('daftar', [MemberAuthController::class, 'register'])
        ->middleware('throttle:member-register')
        ->name('register.store');
    Route::post('keluar', [MemberAuthController::class, 'logout'])->name('logout');

    Route::middleware('member')->group(function (): void {
        Route::get('/', [MemberDashboardController::class, 'index'])->name('dashboard');
        Route::post('tautkan-tiket', [MemberDashboardController::class, 'claimTicket'])
            ->middleware('throttle:ticket-claim')
            ->name('tickets.claim');
        Route::get('profil', [MemberProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profil', [MemberProfileController::class, 'update'])->name('profile.update');
    });
});

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('event', AdminEventController::class)
        ->except(['show'])
        ->parameters(['event' => 'event']);

    Route::get('pendaftar', [AdminRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('pendaftar/ekspor', [AdminRegistrationController::class, 'export'])->name('registrations.export');
    Route::patch('pendaftar/{registration}', [AdminRegistrationController::class, 'update'])->name('registrations.update');
    Route::post('pendaftar/{registration}/verifikasi', [AdminRegistrationController::class, 'verifyPayment'])->name('registrations.verify');
    Route::delete('pendaftar/{registration}', [AdminRegistrationController::class, 'destroy'])->name('registrations.destroy');

    Route::get('pembatalan', [TicketCancellationController::class, 'index'])->name('cancellations.index');
    Route::post('pembatalan', [TicketCancellationController::class, 'cancel'])->name('cancellations.cancel');

    Route::get('pembayaran', [AdminPaymentController::class, 'edit'])->name('payments.edit');
    Route::put('pembayaran', [AdminPaymentController::class, 'update'])->name('payments.update');

    Route::get('anggota', [AdminMemberController::class, 'index'])->name('members.index');
    Route::get('anggota/tambah', [AdminMemberController::class, 'create'])->name('members.create');
    Route::post('anggota', [AdminMemberController::class, 'store'])->name('members.store');
    Route::get('anggota/{member}/ubah', [AdminMemberController::class, 'edit'])->name('members.edit');
    Route::put('anggota/{member}', [AdminMemberController::class, 'update'])->name('members.update');
    Route::delete('anggota/{member}', [AdminMemberController::class, 'destroy'])->name('members.destroy');

    Route::get('galeri', [AdminGalleryController::class, 'index'])->name('gallery.index');
    Route::post('galeri', [AdminGalleryController::class, 'store'])->name('gallery.store');
    Route::get('galeri/{photo}/edit', [AdminGalleryController::class, 'edit'])->name('gallery.edit');
    Route::patch('galeri/{photo}', [AdminGalleryController::class, 'update'])->name('gallery.update');
    Route::delete('galeri/{photo}', [AdminGalleryController::class, 'destroy'])->name('gallery.destroy');

    Route::get('konten', [ContentController::class, 'edit'])->name('content.edit');
    Route::put('konten', [ContentController::class, 'update'])->name('content.update');

    Route::get('teks', [CopyController::class, 'edit'])->name('copy.edit');
    Route::put('teks', [CopyController::class, 'update'])->name('copy.update');

    Route::get('akun', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('akun', [AccountController::class, 'update'])->name('account.update');
    Route::post('akun/mfa/aktifkan', [TwoFactorController::class, 'setup'])->name('mfa.setup');
    Route::post('akun/mfa/konfirmasi', [TwoFactorController::class, 'confirm'])->name('mfa.confirm');
    Route::post('akun/mfa/nonaktifkan', [TwoFactorController::class, 'disable'])->name('mfa.disable');
});
