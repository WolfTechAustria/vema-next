<?php

use App\Exceptions\MailQuotaExceededException;
use App\Http\Controllers\HomepageController;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsureHomepageIsPublished;
use App\Http\Middleware\EnsureMemberProfileIsSelected;
use App\Http\Middleware\EnsureStaffAccountIsActive;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Http\Middleware\EnsureUserCanManageAttendance;
use App\Http\Middleware\EnsureUserCanManageHomepage;
use App\Http\Middleware\EnsureUserCanManageInventory;
use App\Http\Middleware\EnsureUserCanManageInvoices;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\ServeHomepageHost;
use App\Http\Middleware\TrackTenantActivity;
use App\Http\Middleware\UseDemoDatabase;
use App\Services\ProblemRecorder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Plattform-Routen zuerst, damit sie auf der Plattform-Domain Vorrang
        // haben (im Modus "single" registriert central.php nichts).
        web: [
            __DIR__.'/../routes/central.php',
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/homepage.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Eigene Domain einer Vereinshomepage: vor dem Routing auf /site umleiten.
        // Davor muss die Domain weitergereichter Aufrufe feststehen (config/trustedproxy.php).
        $middleware->prepend([TrustProxies::class, ServeHomepageHost::class]);

        // Meldungen von Stripe sind über ihre Signatur abgesichert.
        $middleware->preventRequestForgery(except: ['stripe/webhook']);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active.staff' => EnsureStaffAccountIsActive::class,
            'member.profile' => EnsureMemberProfileIsSelected::class,
            'invoices' => EnsureUserCanManageInvoices::class,
            'feature' => EnsureFeatureEnabled::class,
            'homepage.manage' => EnsureUserCanManageHomepage::class,
            'inventory' => EnsureUserCanManageInventory::class,
            'attendance' => EnsureUserCanManageAttendance::class,
            'two-factor' => EnsureTwoFactorIsConfigured::class,
            'homepage.published' => EnsureHomepageIsPublished::class,
        ]);

        // Plattform-Admin und Mitgliederbereich haben eigene Login-/Startseiten.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->routeIs('central.admin.*') => route('central.admin.login'),
            $request->routeIs('member.*') => route('member.login'),
            default => route('login'),
        });
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->routeIs('central.admin.*') => route('central.admin.tenants'),
            $request->routeIs('member.*') => route('member.profile'),
            default => route('dashboard'),
        });

        // Verein erkennen, dann Testmodus: direkt nach StartSession, also vor
        // Auth und Route-Model-Binding — in genau dieser Reihenfolge.
        $middleware->appendToGroup('web', [
            IdentifyTenant::class,
            UseDemoDatabase::class,
            TrackTenantActivity::class,
        ]);

        // Zugang des Plattform-Admins während eines Updates: der Wartungsmodus
        // liest das (signierte) Cookie, bevor Laravel Cookies entschlüsselt.
        $middleware->encryptCookies(except: ['laravel_maintenance']);
        $middleware->appendToPriorityList(
            StartSession::class,
            IdentifyTenant::class,
        );
        $middleware->appendToPriorityList(
            IdentifyTenant::class,
            UseDemoDatabase::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 404 auf der Vereinshomepage im Design der Homepage.
        $exceptions->render(fn (NotFoundHttpException $exception, Request $request) => app(HomepageController::class)->notFoundResponse($request));

        // E-Mail-Kontingent des Pakets aufgebraucht: Meldung statt Fehlerseite.
        $exceptions->render(fn (MailQuotaExceededException $exception, Request $request) => $request->expectsJson()
            ? null
            : back()->with('error', $exception->getMessage()));

        // Fehlerseiten für den Plattform-Admin festhalten.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() === 500) {
                app(ProblemRecorder::class)->errorPage($exception, $request);
            }

            return $response;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
