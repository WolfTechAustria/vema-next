<?php

use App\Livewire\Members\Create as MembersCreate;
use App\Livewire\Members\Edit as MembersEdit;
use App\Models\Member;
use App\Models\User;
use Livewire\Livewire;

it('offers the phone keypad and a save bar that stays visible on phones', function (string $component, array $parameters) {
    $this->actingAs(User::factory()->admin()->create());

    if ($parameters !== []) {
        $parameters = ['member' => Member::create(['gender' => 'w', 'name' => 'Anna', 'surname' => 'Huber', 'active' => 1])];
    }

    Livewire::test($component, $parameters)
        ->call('addPhone')
        ->assertSeeHtml('type="tel"')
        ->assertSeeHtml('sticky bottom-0');
})->with([
    'edit' => [MembersEdit::class, ['member']],
    'create' => [MembersCreate::class, []],
]);
