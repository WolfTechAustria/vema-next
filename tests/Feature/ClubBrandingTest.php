<?php

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClubBranding;
use App\Services\PdfLetterheadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

beforeEach(function () {
    Storage::fake('branding');
});

function pdfPageCount(string $pdfContent): int
{
    return (new Fpdi)->setSourceFile(StreamReader::createByString($pdfContent));
}

test('a fresh installation starts without club data or branding', function () {
    $setting = Setting::current();

    expect($setting->name)->toBe('VEMA')
        ->and($setting->letterDateLine())->toBe('am '.now()->format('d.m.Y'));

    $branding = app(ClubBranding::class);

    expect($branding->logoPath())->toBeNull()
        ->and($branding->letterheadPath())->toBeNull()
        ->and($branding->signatories())->toBe([]);
});

test('the letter date line uses the letter place and falls back to the city', function () {
    Setting::current()->update(['city' => 'Musterdorf']);

    expect(Setting::current()->letterDateLine())->toBe('Musterdorf, am '.now()->format('d.m.Y'));

    Setting::current()->update(['letter_place' => 'Innsbruck']);

    expect(Setting::current()->letterDateLine())->toBe('Innsbruck, am '.now()->format('d.m.Y'));
});

test('the logo route serves the uploaded logo and 404s without one', function () {
    $this->get(route('branding.logo'))->assertNotFound();

    app(ClubBranding::class)->store('logo', UploadedFile::fake()->image('vereinslogo.png'));

    expect(Setting::current()->logo_path)->toBe('logo.png');
    Storage::disk('branding')->assertExists('logo.png');

    $this->get(route('branding.logo'))->assertOk();
});

test('the login page shows the club name without a logo and the logo once uploaded', function () {
    Setting::current()->update(['name' => 'Trachtenverein Musterdorf']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Trachtenverein Musterdorf')
        ->assertDontSee('branding/logo');

    app(ClubBranding::class)->store('logo', UploadedFile::fake()->image('logo.jpg'));

    $this->get(route('login'))->assertSee('branding/logo');
});

test('replacing a file removes the previous one', function () {
    $branding = app(ClubBranding::class);

    $branding->store('signature_1', UploadedFile::fake()->image('alt.png'));
    $branding->store('signature_1', UploadedFile::fake()->image('neu.jpg'));

    Storage::disk('branding')->assertMissing('signature-1.png');
    Storage::disk('branding')->assertExists('signature-1.jpg');

    $branding->delete('signature_1');

    Storage::disk('branding')->assertMissing('signature-1.jpg');
    expect(Setting::current()->signatory_1_image_path)->toBeNull();
});

test('only configured signatories are printed on letters', function () {
    Setting::current()->update([
        'signatory_1_title' => 'Der Obmann',
        'signatory_1_name' => 'MUSTER Max',
    ]);

    expect(app(ClubBranding::class)->signatories())->toBe([
        ['title' => 'Der Obmann', 'name' => 'MUSTER Max', 'imagePath' => null],
    ]);

    $html = view('pdf.partials.signatures')->render();

    expect($html)->toContain('Der Obmann')
        ->toContain('(MUSTER Max)')
        ->not->toContain('<img');
});

test('PDFs stay unchanged without a letterhead', function () {
    $content = Pdf::loadHTML('<p>Rundschreiben</p>')->output();

    expect(app(PdfLetterheadService::class)->applyClubLetterhead($content))->toBe($content);
});

test('the letterhead is laid under every page of the PDF', function () {
    $letterhead = Pdf::loadHTML('<p>Briefpapier</p>')->output();

    app(ClubBranding::class)->store(
        'letterhead',
        UploadedFile::fake()->createWithContent('briefpapier.pdf', $letterhead)
    );

    $content = Pdf::loadHTML('<p>Seite 1</p><div style="page-break-before: always;">Seite 2</div>')->output();

    $result = app(PdfLetterheadService::class)->applyClubLetterhead($content);

    expect($result)->not->toBe($content)
        ->and(pdfPageCount($result))->toBe(2);
});

test('a large logo is shrunk once for PDFs and keeps its proportions', function () {
    $branding = app(ClubBranding::class);
    $branding->store('logo', UploadedFile::fake()->image('logo.png', 1800, 900));

    $path = $branding->pdfLogoPath();

    expect($path)->not->toBe($branding->logoPath())
        ->and(array_slice(getimagesize($path), 0, 2))->toBe([600, 300])
        ->and($branding->pdfLogoPath())->toBe($path);
});

test('a small logo is used unchanged in PDFs', function () {
    $branding = app(ClubBranding::class);

    expect($branding->pdfLogoPath())->toBeNull();

    $branding->store('logo', UploadedFile::fake()->image('logo.png', 400, 400));

    expect($branding->pdfLogoPath())->toBe($branding->logoPath());
});

test('the member list PDF is created with a large logo', function () {
    app(ClubBranding::class)->store('logo', UploadedFile::fake()->image('logo.png', 1800, 1800));
    Member::create(['gender' => 'm', 'name' => 'Max', 'surname' => 'Muster', 'active' => 1]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('members.pdf.overview'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});
