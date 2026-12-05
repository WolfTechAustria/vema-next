<?php

use App\Livewire\Members\Index as MembersIndex;
use App\Models\Member;
use App\Models\User;
use Livewire\Livewire;

it('shows German page links instead of translation keys', function () {
    app()->setLocale('de');
    $this->actingAs(User::factory()->admin()->create());

    foreach (range(1, 30) as $number) {
        Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster'.$number, 'active' => 1]);
    }

    Livewire::test(MembersIndex::class)
        ->assertSeeHtml('Weiter &rsaquo;')
        ->assertSee('Zeige')
        ->assertDontSee('pagination.next')
        ->assertDontSee('pagination.previous');
});
