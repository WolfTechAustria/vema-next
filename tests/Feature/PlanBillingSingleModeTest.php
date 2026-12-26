<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('an own installation has no booking page and no webhook', function () {
    config(['cashier.secret' => 'sk_test_dummy', 'cashier.webhook.secret' => 'whsec_dummy']);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));

    $this->actingAs($admin)->get('/settings/billing')->assertNotFound();
    $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('Paket &amp; Bezahlung', false);
    $this->post('/stripe/webhook')->assertNotFound();
});
