<?php

use App\Livewire\Application\Form as ApplicationForm;
use App\Livewire\MemberPortal\Profile;
use App\Livewire\Members\ApplicationShow;
use App\Livewire\Members\Create as MembersCreate;
use App\Livewire\Members\Edit as MembersEdit;
use App\Models\Member;
use App\Models\MemberApplication;
use App\Models\Setting;
use App\Models\User;
use App\Services\MemberColumns;
use App\Services\PostcodeDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function addressMember(array $attributes = []): Member
{
    return Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1, ...$attributes]);
}

describe('directory', function () {
    it('finds the places of a postcode', function (string $country, string $zip, array $places) {
        expect(app(PostcodeDirectory::class)->places($country, $zip))->toBe($places);
    })->with([
        'Austria' => ['Österreich', '6320', ['Angerberg']],
        'Germany with leading zero' => ['Deutschland', '01067', ['Dresden']],
        'unknown postcode' => ['Österreich', '9999', []],
        'wrong number of digits' => ['Österreich', '83022', []],
        'unsafe input' => ['Deutschland', '.....', []],
        'country without directory' => ['Schweiz', '8001', []],
    ]);

    it('only names a unique place when there is one', function () {
        $directory = app(PostcodeDirectory::class);

        expect($directory->uniquePlace('Deutschland', '83022'))->toBe('Rosenheim')
            ->and($directory->uniquePlace('Deutschland', '01945'))->toBeNull();
    });

    it('is built from the source files without expired postcodes and districts', function () {
        $folder = storage_path('framework/testing/postcodes-'.uniqid());
        File::ensureDirectoryExists($folder);

        $row = ['bezirk' => '', 'bundesland' => 'T', 'gueltigab' => '1972-01-01', 'gueltigbis' => null, 'adressierbar' => 'Ja'];
        File::put($folder.'/plz.json', json_encode(['data' => [
            ['plz' => 6320, 'ort' => 'Angerberg', ...$row],
            ['plz' => 6399, 'ort' => 'Altort', ...$row, 'gueltigbis' => '2001-01-01'],
            ['plz' => 6398, 'ort' => 'Postfach', ...$row, 'adressierbar' => 'Nein'],
        ]]));
        File::put($folder.'/DE.txt', implode("\n", [
            "DE\t01067\tDresden Friedrichstadt", "DE\t01067\tDresden",
            "DE\t78595\tHausen ob Verena", "DE\t78595\tHausen",
        ]));

        $this->artisan('postcodes:build', ['austria' => $folder.'/plz.json', 'germany' => $folder.'/DE.txt', '--target' => $folder.'/out'])
            ->assertSuccessful();

        expect(File::get($folder.'/out/at.tsv'))->toBe("6320\tAngerberg\n")
            ->and(File::get($folder.'/out/de.tsv'))->toBe("01067\tDresden\n78595\tHausen|Hausen ob Verena\n");

        File::deleteDirectory($folder);
    });
});

describe('member form', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    it('fills in the place and saves the address', function () {
        Livewire::test(MembersCreate::class)
            ->set('gender', 'w')->set('name', 'Anna')->set('surname', 'Huber')
            ->set('street', 'Dorf 1')
            ->set('zip', '6320 Angerberg')
            ->assertSet('zip', '6320')
            ->assertSet('city', 'Angerberg')
            ->call('save')
            ->assertHasNoErrors();

        expect(Member::sole())
            ->zip->toBe('6320')
            ->city->toBe('Angerberg')
            ->country->toBe('Österreich')
            ->foreignCountry()->toBeNull();
    });

    it('offers all places of a German postcode and keeps the leading zero', function () {
        Livewire::test(MembersCreate::class)
            ->set('gender', 'w')->set('name', 'Anna')->set('surname', 'Huber')
            ->set('country', 'Deutschland')
            ->set('zip', '01945')
            ->assertSet('city', '')
            ->assertSee('mehrere Orte')
            ->assertSee('Ruhland')
            ->call('choosePlace', 6)
            ->assertSet('city', 'Ruhland')
            ->call('save')
            ->assertHasNoErrors();

        expect(Member::sole())->zip->toBe('01945')->city->toBe('Ruhland')->foreignCountry()->toBe('Deutschland');
    });

    it('replaces a suggested place but never a typed one', function () {
        Livewire::test(MembersCreate::class)
            ->set('zip', '6320')
            ->set('zip', '6300')
            ->assertSet('city', 'Wörgl')
            ->set('city', 'Wörgl-Boden')
            ->set('zip', '6320')
            ->assertSet('city', 'Wörgl-Boden');
    });

    it('checks the postcode against the country', function () {
        Livewire::test(MembersCreate::class)
            ->set('zip', '83022')
            ->call('save')
            ->assertHasErrors('zip')
            ->assertSee('zuerst das Land ändern')
            ->set('country', 'Deutschland')
            ->assertSet('city', 'Rosenheim')
            ->call('save')
            ->assertHasNoErrors('zip')
            ->set('country', 'other')
            ->call('save')
            ->assertHasErrors('otherCountry');
    });

    it('opens and saves addresses in any other country', function () {
        $member = addressMember(['zip' => '1012 AB', 'city' => 'Amsterdam', 'country' => 'Niederlande']);

        Livewire::test(MembersEdit::class, ['member' => $member])
            ->assertSet('country', 'other')
            ->assertSet('otherCountry', 'Niederlande')
            ->assertSet('zip', '1012 AB')
            ->set('zip', '1013 CD')
            ->assertSet('city', 'Amsterdam')
            ->call('save')
            ->assertHasNoErrors();

        expect($member->refresh())->zip->toBe('1013 CD')->country->toBe('Niederlande');
    });
});

it('lets members change their place in the portal', function () {
    $member = loginPortalMember();
    $member->update(['street' => 'Dorf 1', 'zip' => '6320', 'city' => 'Angerberg']);

    Livewire::test(Profile::class)
        ->assertSet('city', 'Angerberg')
        ->set('country', 'Deutschland')
        ->set('zip', '83022')
        ->assertSet('city', 'Rosenheim')
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($member->refresh())->zip->toBe('83022')->city->toBe('Rosenheim')->country->toBe('Deutschland');
});

it('takes place and country from the online application over to the member', function () {
    Mail::fake();
    Setting::current()->update(['application_enabled' => true]);

    $form = Livewire::test(ApplicationForm::class)
        ->set('country', 'Deutschland')
        ->set('zip', '83022')
        ->assertSet('city', 'Rosenheim');

    $application = MemberApplication::factory()->create(['zip' => $form->get('zip'), 'city' => $form->get('city'), 'country' => 'Deutschland']);

    expect($application->addressLine())->toEndWith('83022 Rosenheim, Deutschland');

    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ApplicationShow::class, ['application' => $application])->call('approve')->assertHasNoErrors();

    expect(Member::sole())->zip->toBe('83022')->city->toBe('Rosenheim')->country->toBe('Deutschland');
});

it('prints the country only on letters abroad', function () {
    $austrian = addressMember(['zip' => '6320', 'city' => 'Angerberg', 'country' => 'Österreich']);
    $german = addressMember(['zip' => '83022', 'city' => 'Rosenheim', 'country' => 'Deutschland']);
    $settings = Setting::current();

    $overview = view('pdf.members-overview', ['members' => collect([$austrian, $german])->each->load('emails', 'phones'), 'settings' => $settings, 'title' => 'Mitglieder'])->render();

    expect($overview)->toContain('Angerberg', 'Rosenheim', 'Deutschland')
        ->not->toContain('Österreich');

    expect(app(MemberColumns::class)->value($german, 'country'))->toBe('Deutschland')
        ->and(app(MemberColumns::class)->value($german, 'city'))->toBe('Rosenheim');
});

it('fills the place of existing members during the update', function () {
    $migration = require database_path('migrations/2026_12_29_180000_add_city_and_country_to_members_table.php');
    $migration->down();

    DB::table('tb_city')->insert(['zip' => 6300, 'city' => 'Wörgl-Umgebung']);

    $ids = collect(['6300', '6320', '9999', '83022', '01945', '39100', '94099', null])
        ->map(fn (?string $zip) => DB::table('tb_members')->insertGetId(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1, 'zip' => $zip], 'memberID'));

    DB::table('tb_member_applications')->insert([
        'applied_on' => '2026-12-01', 'name' => 'Max', 'surname' => 'Muster', 'email' => 'max@example.com', 'status' => 'approved',
        'memberID' => $ids[4], 'zip' => '01945', 'city' => 'Ruhland',
    ]);

    $migration->up();

    $addresses = DB::table('tb_members')->orderBy('memberID')->get(['city', 'country'])->map(fn ($row) => [$row->city, $row->country]);

    expect($addresses[0])->toBe(['Wörgl-Umgebung', 'Österreich'])
        ->and($addresses[1])->toBe(['Angerberg', 'Österreich'])
        ->and($addresses[2])->toBe([null, 'Österreich'])
        ->and($addresses[3])->toBe(['Rosenheim', 'Deutschland'])
        ->and($addresses[4])->toBe(['Ruhland', 'Deutschland'])
        ->and($addresses[5])->toBe([null, 'Österreich'])
        ->and($addresses[6])->toBe(['Ruhstorf an der Rott', 'Deutschland'])
        ->and($addresses[7])->toBe([null, 'Österreich']);
});
