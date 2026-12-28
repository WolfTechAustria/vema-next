<?php

namespace App\Services;

use App\Models\Setting;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Logo, Briefpapier und Unterschriften des Vereins. Die Dateien liegen auf
 * der Disk "branding", die relativen Pfade in tb_settings.
 */
class ClubBranding
{
    /**
     * Upload-Slot → Spalte in tb_settings und Dateiname ohne Endung.
     *
     * @var array<string, array{column: string, basename: string}>
     */
    public const SLOTS = [
        'logo' => ['column' => 'logo_path', 'basename' => 'logo'],
        'letterhead' => ['column' => 'letterhead_path', 'basename' => 'letterhead'],
        'list_background' => ['column' => 'list_background_path', 'basename' => 'list-background'],
        'signature_1' => ['column' => 'signatory_1_image_path', 'basename' => 'signature-1'],
        'signature_2' => ['column' => 'signatory_2_image_path', 'basename' => 'signature-2'],
    ];

    private const PDF_LOGO_EDGE = 600;

    public function disk(): Filesystem
    {
        return Storage::disk('branding');
    }

    /**
     * Absoluter Dateipfad (für DomPDF / FPDI) oder null, wenn nicht hinterlegt.
     */
    public function path(string $slot): ?string
    {
        $relativePath = Setting::current()->{$this->column($slot)};

        if (blank($relativePath) || ! $this->disk()->exists($relativePath)) {
            return null;
        }

        return $this->disk()->path($relativePath);
    }

    public function logoPath(): ?string
    {
        return $this->path('logo');
    }

    /**
     * Logo für PDFs, höchstens PDF_LOGO_EDGE Pixel groß. DomPDF entpackt PNGs
     * mit Transparenz vollständig, ein großes Logo sprengt dabei das
     * Speicherlimit. Die verkleinerte Fassung liegt neben dem Logo und wird
     * nach einem neuen Upload neu erzeugt.
     */
    public function pdfLogoPath(): ?string
    {
        $path = $this->logoPath();
        $size = $path === null ? false : @getimagesize($path);

        if ($path === null || $size === false || max($size[0], $size[1]) <= self::PDF_LOGO_EDGE) {
            return $path;
        }

        $directory = 'pdf-logo';
        $relativePath = $directory.'/'.filemtime($path).'-'.substr(md5($path), 0, 8).'.png';

        if (! $this->disk()->exists($relativePath)) {
            app(MemoryLimit::class)->ensureForImage($path);
            $source = @imagecreatefromstring((string) file_get_contents($path));

            if ($source === false) {
                return $path;
            }

            $this->disk()->deleteDirectory($directory);
            $this->disk()->put($relativePath, $this->shrinkToPng($source));
        }

        return $this->disk()->path($relativePath);
    }

    private function shrinkToPng(GdImage $source): string
    {
        $scale = self::PDF_LOGO_EDGE / max(imagesx($source), imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagepng($canvas, null, 9);

        return (string) ob_get_clean();
    }

    public function letterheadPath(): ?string
    {
        return $this->path('letterhead');
    }

    /**
     * Hintergrund für Listen (Dienstplan, Geburtstagsliste) — im Gegensatz
     * zum Briefpapier ohne Adressfeld.
     */
    public function listBackgroundPath(): ?string
    {
        return $this->path('list_background');
    }

    /**
     * Seitenränder für Listen in Millimetern.
     *
     * @return array{top: int, right: int, bottom: int, left: int}
     */
    public function listMargins(): array
    {
        $setting = Setting::current();

        return [
            'top' => (int) ($setting->list_margin_top ?? 15),
            'right' => (int) ($setting->list_margin_right ?? 15),
            'bottom' => (int) ($setting->list_margin_bottom ?? 15),
            'left' => (int) ($setting->list_margin_left ?? 15),
        ];
    }

    /**
     * Öffentliche, absolute URL des Logos (Login-Seiten, E-Mail-Signatur).
     * Der Zeitstempel im Query-String sorgt nach einem neuen Upload für
     * frische Bilder trotz Browser-Cache.
     */
    public function logoUrl(): ?string
    {
        $path = $this->logoPath();

        if ($path === null) {
            return null;
        }

        return route('branding.logo', ['v' => filemtime($path)]);
    }

    /**
     * Unterschriften für Briefe — nur Einträge mit Funktion oder Name.
     *
     * @return array<int, array{title: string, name: string, imagePath: ?string}>
     */
    public function signatories(): array
    {
        $setting = Setting::current();
        $signatories = [];

        foreach ([1, 2] as $number) {
            $title = (string) $setting->{"signatory_{$number}_title"};
            $name = (string) $setting->{"signatory_{$number}_name"};

            if ($title === '' && $name === '') {
                continue;
            }

            $signatories[] = [
                'title' => $title,
                'name' => $name,
                'imagePath' => $this->path("signature_{$number}"),
            ];
        }

        return $signatories;
    }

    /**
     * Speichert eine hochgeladene Datei im Slot und ersetzt die bisherige.
     */
    public function store(string $slot, UploadedFile $file): string
    {
        $this->delete($slot);

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $relativePath = self::SLOTS[$slot]['basename'].'.'.$extension;

        $this->disk()->putFileAs('', $file, $relativePath);

        Setting::current()->update([$this->column($slot) => $relativePath]);

        return $relativePath;
    }

    public function delete(string $slot): void
    {
        $setting = Setting::current();
        $relativePath = $setting->{$this->column($slot)};

        if (filled($relativePath)) {
            $this->disk()->delete($relativePath);
        }

        $setting->update([$this->column($slot) => null]);
    }

    private function column(string $slot): string
    {
        if (! isset(self::SLOTS[$slot])) {
            throw new InvalidArgumentException("Unbekannter Branding-Slot: {$slot}");
        }

        return self::SLOTS[$slot]['column'];
    }
}
