<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;

it('shows the vemat page with the reason for forbidden responses', function () {
    Route::get('/_forbidden-test', fn () => abort(403, 'Nur für Administratoren.'));

    $this->get('/_forbidden-test')
        ->assertForbidden()
        ->assertSee('Dieser Bereich ist gesperrt.')
        ->assertSee('Nur für Administratoren.');
});

it('replaces the english default message', function () {
    Route::get('/_forbidden-test', fn () => throw new AuthorizationException);

    $this->get('/_forbidden-test')
        ->assertForbidden()
        ->assertSee('Für diese Seite fehlt die nötige Berechtigung.')
        ->assertDontSee('This action is unauthorized.');
});

it('keeps the static page of the web server in sync with the view', function () {
    config(['tenancy.website_url' => 'https://vemat.at']);

    expect(trim(file_get_contents(public_path('403.html'))))
        ->toBe(trim(view('errors.403')->render()))
        ->and(file_get_contents(public_path('.htaccess')))->toContain('ErrorDocument 403 /403.html');
});
