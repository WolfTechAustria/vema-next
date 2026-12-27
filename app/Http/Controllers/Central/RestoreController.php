<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\TenantDeletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Link zur Wiederherstellung aus der Löschmail. Wie bei der Registrierung
 * zeigt GET nur eine Seite mit Button, weil Mailprogramme Links öffnen.
 */
class RestoreController extends Controller
{
    public function show(string $token, TenantDeletion $deletion): View|Response
    {
        $tenant = $deletion->findRestorableByToken($token);

        if (! $tenant) {
            return response()->view('central.restore-invalid', status: 404);
        }

        return view('central.restore', [
            'tenant' => $tenant,
            'token' => $token,
        ]);
    }

    public function store(string $token, TenantDeletion $deletion): RedirectResponse|Response
    {
        $tenant = $deletion->findRestorableByToken($token);

        if (! $tenant) {
            return response()->view('central.restore-invalid', status: 404);
        }

        $deletion->restore($tenant);

        return redirect()->away($tenant->url().'/login');
    }
}
