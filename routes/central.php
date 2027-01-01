<?php

use App\Http\Controllers\Central\AdminLoginController;
use App\Http\Controllers\Central\NewsFeedController;
use App\Http\Controllers\Central\RegistrationController;
use App\Http\Controllers\Central\RestoreController;
use App\Http\Controllers\Central\StripeWebhookController;
use App\Http\Controllers\Central\SupportLoginController;
use App\Livewire\Central\Admin\Account;
use App\Livewire\Central\Admin\News;
use App\Livewire\Central\Admin\Plans;
use App\Livewire\Central\Admin\Problems;
use App\Livewire\Central\Admin\TenantDetail;
use App\Livewire\Central\Admin\Tenants;
use App\Livewire\Central\Admin\Updates;
use App\Livewire\Central\Admin\Withdrawals;
use App\Livewire\Central\FindClub;
use App\Livewire\Central\Register;
use App\Livewire\Central\Withdrawal;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Plattform-Routen (nur TENANCY_MODE=multi)
|--------------------------------------------------------------------------
|
| Nur auf dem Plattform-Host (z. B. app.vemat.at) erreichbar. Namen beginnen
| mit "central." — IdentifyTenant lässt dort nur diese zu. Im Modus "single"
| wird hier nichts registriert.
|
*/

if (config('tenancy.mode') !== 'multi') {
    return;
}

Route::domain(config('tenancy.platform_host'))->group(function () {
    Route::redirect('/', '/login')->name('central.home');

    Route::livewire('/login', FindClub::class)->name('central.find-club');

    // Link „Mitglieder-Login“ der Website: Verein finden, dann zum Mitglieder-Login.
    Route::redirect('/member/login', '/login?ziel=mitglieder')->name('central.member-login');

    Route::livewire('/registrieren', Register::class)->name('central.register');

    // Neuigkeiten für eigene Installationen (Schlüssel als Bearer-Token).
    Route::get('/api/neuigkeiten', NewsFeedController::class)
        ->middleware('throttle:30,1')
        ->name('central.news-feed');

    Route::get('/registrieren/bestaetigen/{token}', [RegistrationController::class, 'showVerification'])
        ->name('central.register.verify');

    Route::post('/registrieren/bestaetigen/{token}', [RegistrationController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('central.register.verify.store');

    // Link aus der E-Mail zur Löschung eines Vereins.
    Route::get('/wiederherstellen/{token}', [RestoreController::class, 'show'])->name('central.restore');

    Route::post('/wiederherstellen/{token}', [RestoreController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('central.restore.store');

    // Vertrag online widerrufen, bewusst ohne Anmeldung.
    Route::livewire('/widerruf', Withdrawal::class)->name('central.withdrawal');

    // Meldungen von Stripe zur Bezahlung der Pakete (signiert).
    Route::post('/stripe/webhook', StripeWebhookController::class)->name('central.stripe.webhook');

    // Plattform-Admin (Guard "platform").
    Route::prefix('admin')->group(function () {
        Route::middleware('guest:platform')->group(function () {
            Route::get('/login', [AdminLoginController::class, 'create'])->name('central.admin.login');
            Route::post('/login', [AdminLoginController::class, 'store'])->name('central.admin.login.store');
        });

        Route::middleware('auth:platform')->group(function () {
            Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('central.admin.logout');

            Route::livewire('/', Tenants::class)->name('central.admin.tenants');
            Route::livewire('/vereine/{tenant}', TenantDetail::class)->name('central.admin.tenants.show');

            Route::post('/vereine/{tenant}/anmelden', SupportLoginController::class)
                ->middleware('throttle:20,1')
                ->name('central.admin.tenants.support-login');

            Route::livewire('/pakete', Plans::class)->name('central.admin.plans');

            Route::livewire('/neuigkeiten', News::class)->name('central.admin.news');

            Route::livewire('/widerrufe', Withdrawals::class)->name('central.admin.withdrawals');

            Route::livewire('/probleme', Problems::class)->name('central.admin.problems');

            Route::livewire('/updates', Updates::class)->name('central.admin.updates');

            Route::livewire('/konto', Account::class)->name('central.admin.account');
        });
    });
});
