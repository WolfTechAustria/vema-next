<?php

use App\Models\PlatformProblem;
use App\Models\PlatformUpdate;
use App\Models\TenantActivity;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Vereinsbezogene Jobs laufen über "tenants:run": im Modus "single" genau
 * einmal wie bisher, im Modus "multi" für jeden freigeschalteten Verein.
 */

// täglich morgens: rund/halbrund-Reminder
Schedule::command('tenants:run', ['birthdays:send-reminders'])
    ->dailyAt('07:00')
    ->withoutOverlapping();

// am 1. jedes Monats: PDF-Geburtstagsliste an den Vorstand
Schedule::command('tenants:run', ['birthdays:send-monthly-list'])
    ->monthlyOn(1, '06:30')
    ->withoutOverlapping();

Schedule::command('tenants:run', ['duty:send-reminders'])
    ->dailyAt('07:00')
    ->withoutOverlapping();

// montags: fällige Material-Prüfungen und überfällige Rückgaben an Admins/Zeugwarte
Schedule::command('tenants:run', ['inventory:send-reminders'])
    ->weeklyOn(1, '07:15')
    ->withoutOverlapping();

// täglich: unbestätigte Online-Anmeldungen löschen
Schedule::command('tenants:run', ['applications:prune'])
    ->dailyAt('03:40')
    ->withoutOverlapping();

// stündlich: Termine aus externen iCal-Kalendern übernehmen
Schedule::command('tenants:run', ['events:sync-external'])
    ->hourly()
    ->withoutOverlapping();

// alle 5 Minuten: Homepage-Beiträge aus dem Beitrags-Postfach übernehmen
Schedule::command('tenants:run', ['homepage:fetch-mail-posts'])
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Testmodus: Test-DB nachts auf Live-Stand (nur wenn in den Einstellungen gewählt)
Schedule::command('tenants:run', ['demo:reset --if-nightly'])
    ->dailyAt(config('demo.reset_time'))
    ->withoutOverlapping();

// Eigene Installation: Neuigkeiten zu VEMA von der Plattform holen
if (config('tenancy.mode') !== 'multi') {
    Schedule::command('platform-news:pull')
        ->hourly()
        ->withoutOverlapping();
}

// Plattform: abgelaufene, nie bestätigte Registrierungen entfernen, Erinnerungen
if (config('tenancy.mode') === 'multi') {
    // Aufträge aus dem Plattform-Admin („Updates“). Auch im Wartungsmodus, damit
    // sich ein fehlgeschlagenes Update wiederholen lässt.
    Schedule::command('vema:update', ['--pending'])
        ->everyMinute()
        ->when(fn () => PlatformUpdate::hasDue())
        ->evenInMaintenanceMode();

    // Neue Fehlerseiten sofort an den Betreiber melden
    Schedule::command('platform-problems:notify')
        ->everyMinute()
        ->when(fn () => PlatformProblem::query()->dueForNotification()->exists());

    Schedule::call(fn () => PlatformProblem::query()->where('last_seen_at', '<', now()->subDays(PlatformProblem::KEEP_DAYS))->delete())
        ->name('platform-problems:prune')
        ->dailyAt('04:35');

    // „Gerade aktiv“ braucht nur die letzten Minuten
    Schedule::call(fn () => TenantActivity::query()->where('last_seen_at', '<', now()->subDay())->delete())
        ->name('tenant-activity:prune')
        ->dailyAt('04:30');

    Schedule::command('tenants:prune-unverified')
        ->dailyAt('04:00')
        ->withoutOverlapping();

    // Vereine nach Ablauf der Wiederherstellungsfrist endgültig löschen
    Schedule::command('tenants:prune-deleted')
        ->dailyAt('04:15')
        ->withoutOverlapping();

    // Kennzahlen der Mitgliedsvereine für die Verbandszentrale
    Schedule::command('federation:collect-statistics')
        ->dailyAt('03:30')
        ->withoutOverlapping();

    // Abos nach Ablauf der Nachfrist beenden
    Schedule::command('tenants:enforce-payments')
        ->dailyAt('07:30')
        ->withoutOverlapping();

    // Erinnerungen an Testende und Lizenzablauf
    Schedule::command('tenants:send-reminders')
        ->dailyAt('08:00')
        ->withoutOverlapping();
}
