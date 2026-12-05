<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    app()->setLocale('de');
});

it('shows German validation messages instead of translation keys', function () {
    $errors = Validator::make(
        ['email' => 'kein-mail', 'surname' => ''],
        ['email' => 'email', 'surname' => 'required'],
    )->errors();

    expect($errors->first('email'))->toBe('E-Mail-Adresse muss eine gültige E-Mail-Adresse sein.')
        ->and($errors->first('surname'))->toBe('Nachname muss ausgefüllt werden.');
});

it('translates every validation message of the framework', function () {
    $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $german = require lang_path('de/validation.php');

    $messageKeys = fn (array $lines) => array_keys(Arr::dot(Arr::except($lines, ['custom', 'attributes'])));

    expect(array_diff($messageKeys($english), $messageKeys($german)))->toBe([]);
});

it('shows German login and password reset messages', function () {
    expect(__('auth.failed'))->toBe('Diese Zugangsdaten stimmen nicht mit unseren Daten überein.')
        ->and(__('passwords.sent'))->not->toBe('passwords.sent');
});
