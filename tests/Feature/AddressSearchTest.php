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
use App\Services\AddressDirectory;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/**
 * @return list<string>
 */
function foundAddresses(string $input, string $nearZip = '6320'): array
{
    return array_map(
        fn (array $address) => $address['street'].', '.$address['zip'].' '.$address['city'],
        app(AddressDirectory::class)->search($input, $nearZip)
    );
}

describe('directory', function () {
    it('finds the whole address', function (string $input, string $address) {
        expect(foundAddresses($input)[0] ?? null)->toBe($address);
    })->with([
        'street and number' => ['Embach 5', 'Embach 5, 6320 Angerberg'],
        'with the place' => ['embach 5 ang', 'Embach 5, 6320 Angerberg'],
        'with a comma' => ['Dorfstraße 12, Bad Häring', 'Dorfstraße 12, 6323 Bad Häring'],
        'with the postcode' => ['Dorfstraße 12, 6323', 'Dorfstraße 12, 6323 Bad Häring'],
        'postcode instead of a number' => ['Embach 6320', 'Embach, 6320 Angerberg'],
        'abbreviation' => ['Dorfstr. 12', 'Dorfstraße 12, 6323 Bad Häring'],
        'other spelling' => ['drei grafen strasse 1 bad haering', 'Drei-Grafen-Straße 1, 6323 Bad Häring'],
        'number inside the street name' => ['Straße des 12. Februar 3', 'Straße des 12. Februar 3, 4400 Steyr'],
        'no number yet' => ['Embach', 'Embach, 6320 Angerberg'],
        'full place name' => ['Hauptplatz st. johann in tirol', 'Hauptplatz, 6380 St. Johann in Tirol'],
    ]);

    it('lists nearby addresses first and stays short', function () {
        expect(foundAddresses('Dorfstraße 12', '6320'))->toHaveCount(AddressDirectory::MAX_RESULTS)
            ->and(foundAddresses('Mariahilfer Straße 1', '1010')[0])->toEndWith('Wien');
    });

    it('only offers streets that have the house number', function () {
        // Embach gibt es auch in 5651 Lend, dort aber keine Nummer 175.
        expect(foundAddresses('Embach 175'))->toBe(['Embach 175, 6320 Angerberg']);
    });

    it('still offers the street for an unknown house number', function () {
        expect(foundAddresses('Embach 999, Angerberg'))->toBe(['Embach 999, 6320 Angerberg']);
    });

    it('finds nothing for short, unknown or odd input', function (string $input) {
        expect(foundAddresses($input))->toBe([]);
    })->with(['', 'Em', 'Xyzxyz 5', '((5', '.*']);

    it('is built from the address register', function () {
        $folder = storage_path('framework/testing/addresses-'.uniqid());
        File::ensureDirectoryExists($folder);

        $address = fn (string $street, string $number) => '"1";"6320";"'.$street.'";"'.$number."\"\n";

        $archive = new ZipArchive;
        $archive->open($folder.'/register.zip', ZipArchive::CREATE);
        $archive->addFromString('Aktualitaetsstand.txt', 'Stichtag der enthaltenen Daten: 01.10.2026');
        $archive->addFromString('STRASSE.csv', "\u{FEFF}SKZ;STRASSENNAME;ZUSTELLORT\n\"01\";\"Embach\";\"Angerberg\"\n\"02\";\"Ährenweg\";\"Angerberg\"\n\"03\";\"Ohne Adresse\";\"Angerberg\"\n");
        $archive->addFromString('ADRESSE.csv', "\u{FEFF}ADRCD;PLZ;SKZ;HNR_ADR_ZUSAMMEN\n"
            .$address('01', '10').$address('01', '2').$address('01', '1').$address('01', '3').$address('01', '3a').$address('01', '3').$address('02', '7'));
        $archive->close();

        $this->artisan('addresses:build', ['register' => $folder.'/register.zip', '--target' => $folder])->assertSuccessful();

        expect(File::get($folder.'/at-addresses.tsv'))
            ->toBe("01.10.2026\nÄhrenweg\t6320\tAngerberg\t7\nEmbach\t6320\tAngerberg\t1:3,10,3a\n");

        File::deleteDirectory($folder);
    });
});

describe('member form', function () {
    beforeEach(function () {
        Setting::current()->update(['zip' => '6320']);
        $this->actingAs(User::factory()->admin()->create());
    });

    it('fills in the whole address with one click', function () {
        Livewire::test(MembersCreate::class)
            ->set('gender', 'w')->set('name', 'Anna')->set('surname', 'Huber')
            ->set('street', 'embach 5')
            ->assertSee('6320 Angerberg')
            ->assertSee('© Österreichisches Adressregister, Stichtagsdaten vom 01.10.2026')
            ->call('chooseAddress', 'Embach 5', '6320', 'Angerberg')
            ->assertSet('street', 'Embach 5')
            ->assertSet('zip', '6320')
            ->assertSet('city', 'Angerberg')
            ->assertDontSee('Österreichisches Adressregister')
            ->call('save')
            ->assertHasNoErrors();

        expect(Member::sole())->street->toBe('Embach 5')->zip->toBe('6320')->city->toBe('Angerberg');
    });

    it('lets the house number follow and saves no trailing space', function () {
        Livewire::test(MembersCreate::class)
            ->set('gender', 'w')->set('name', 'Anna')->set('surname', 'Huber')
            ->call('chooseAddress', 'Embach', '6320', 'Angerberg')
            ->assertSet('street', 'Embach ')
            ->call('save')
            ->assertHasNoErrors();

        expect(Member::sole()->street)->toBe('Embach');
    });

    it('finds the new address of a member who moved', function () {
        $member = Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1, 'street' => 'Embach 5', 'zip' => '6320', 'city' => 'Angerberg']);

        Livewire::test(MembersEdit::class, ['member' => $member])
            ->assertDontSee('Österreichisches Adressregister')
            ->set('street', 'Mariahilfer Straße 1 Wien')
            ->assertSee('1060 Wien')
            ->call('chooseAddress', 'Mariahilfer Straße 1', '1060', 'Wien')
            ->call('save')
            ->assertHasNoErrors();

        expect($member->refresh())->zip->toBe('1060')->city->toBe('Wien');
    });

    it('replaces the old place even if the postcode directory does not know the postcode', function () {
        Livewire::test(MembersCreate::class)
            ->set('zip', '6320')
            ->assertSet('city', 'Angerberg')
            ->call('chooseAddress', 'Teststraße 1', '3109', 'St.Pölten')
            ->assertSet('zip', '3109')
            ->assertSet('city', 'St.Pölten');
    });

    it('does not search abroad', function () {
        Livewire::test(MembersCreate::class)
            ->set('country', 'Deutschland')
            ->set('street', 'Embach 5')
            ->assertDontSee('Österreichisches Adressregister');
    });
});

it('searches in the portal and in both application forms', function () {
    Setting::current()->update(['application_enabled' => true, 'zip' => '6320']);

    Livewire::test(ApplicationForm::class)->set('street', 'embach 5')->assertSee('6320 Angerberg');

    loginPortalMember();
    Livewire::test(Profile::class)->set('street', 'embach 5')->assertSee('6320 Angerberg');

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ApplicationShow::class, ['application' => MemberApplication::factory()->create()])
        ->call('edit')
        ->set('street', 'embach 5')
        ->assertSee('6320 Angerberg');
});
