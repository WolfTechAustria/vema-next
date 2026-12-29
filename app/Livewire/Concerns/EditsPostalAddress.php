<?php

namespace App\Livewire\Concerns;

use App\Models\Setting;
use App\Services\AddressDirectory;
use App\Services\PostcodeDirectory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * Straße, PLZ, Ort und Land in einem Formular (Felder:
 * partials/address-fields). Das Straßenfeld sucht ganze Adressen in den
 * mitgelieferten Verzeichnissen; alle Felder bleiben frei änderbar.
 */
trait EditsPostalAddress
{
    public string $street = '';

    public string $zip = '';

    public string $city = '';

    /** Österreich, Deutschland oder „other“ (dann zählt $otherCountry) */
    public string $country = PostcodeDirectory::AUSTRIA;

    public string $otherCountry = '';

    /** Zuletzt übernommener Ort — nur dieser wird bei einer neuen PLZ ersetzt. */
    public string $suggestedCity = '';

    protected function fillPostalAddress(?string $zip, ?string $city, ?string $country): void
    {
        $country = $country ?: PostcodeDirectory::AUSTRIA;
        $listed = app(PostcodeDirectory::class)->digits($country) !== null;

        $this->country = $listed ? $country : 'other';
        $this->otherCountry = $listed ? '' : $country;
        $this->zip = $this->normalizeZip($zip ?? '');
        $this->city = $city ?? '';
        $this->suggestedCity = $this->city;
        $this->suggestCity();
    }

    public function updatedZip(string $value): void
    {
        $this->zip = $this->normalizeZip($value);
        $this->suggestCity();
    }

    public function updatedCountry(): void
    {
        $this->resetValidation(['zip', 'country', 'otherCountry']);
        $this->suggestCity();
    }

    /**
     * Orte zur Auswahl, wenn die Postleitzahl zu mehreren gehört.
     *
     * @return list<string>
     */
    #[Computed]
    public function placeChoices(): array
    {
        $places = app(PostcodeDirectory::class)->places($this->country, $this->zip);

        return count($places) > 1 ? $places : [];
    }

    public function choosePlace(int $index): void
    {
        $place = $this->placeChoices()[$index] ?? null;

        if ($place !== null) {
            $this->city = $place;
            $this->suggestedCity = $place;
            $this->resetValidation('city');
        }
    }

    /**
     * Ganze Adressen zur Eingabe im Straßenfeld (nur Österreich). Leer, sobald
     * die Eingabe schon zur eingetragenen Postleitzahl passt.
     *
     * @return list<array{street: string, zip: string, city: string, detail: ?string}>
     */
    #[Computed]
    public function addressChoices(): array
    {
        if ($this->country !== PostcodeDirectory::AUSTRIA) {
            return [];
        }

        $nearZip = $this->zip !== '' ? $this->zip : (string) Setting::current()->zip;
        $choices = app(AddressDirectory::class)->search($this->street, $nearZip);

        foreach ($choices as $choice) {
            if ($choice['street'] === trim($this->street) && $choice['zip'] === $this->zip) {
                return [];
            }
        }

        return $choices;
    }

    /**
     * Ohne Hausnummer bleibt ein Leerzeichen stehen, damit sie gleich
     * weitergetippt werden kann.
     */
    public function chooseAddress(string $street, string $zip, string $city): void
    {
        $this->street = preg_match('/\d/', $street) === 1 ? $street : $street.' ';
        $this->country = PostcodeDirectory::AUSTRIA;
        $this->zip = $this->normalizeZip($zip);
        $this->city = $city;
        $this->suggestedCity = $city;
        $this->resetValidation(['street', 'zip', 'city', 'country']);
    }

    /**
     * Einen selbst eingetippten Ort nie überschreiben.
     */
    private function suggestCity(): void
    {
        if ($this->city !== '' && $this->city !== $this->suggestedCity) {
            return;
        }

        $places = app(PostcodeDirectory::class)->places($this->country, $this->zip);

        if ($places === [] || in_array($this->city, $places, true)) {
            return;
        }

        $this->city = count($places) === 1 ? $places[0] : '';
        $this->suggestedCity = $this->city;
    }

    /**
     * Aus „6300 Wörgl“ wird „6300“. Andere Länder haben auch Buchstaben in
     * der Postleitzahl, dort bleibt die Eingabe unverändert.
     */
    private function normalizeZip(string $value): string
    {
        $value = trim($value);

        if ($this->country !== 'other' && preg_match('/^(\d{4,})\D.*$/', $value, $matches) === 1) {
            return $matches[1];
        }

        return $value;
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function postalAddressRules(bool $required = false): array
    {
        $presence = $required ? 'required' : 'nullable';
        $digits = app(PostcodeDirectory::class)->digits($this->country);

        return [
            'zip' => [$presence, 'string', $digits !== null ? 'regex:/^\d{'.$digits.'}$/' : 'max:10'],
            'city' => [$presence, 'string', 'max:100'],
            'country' => ['required', Rule::in([PostcodeDirectory::AUSTRIA, PostcodeDirectory::GERMANY, 'other'])],
            'otherCountry' => ['nullable', 'required_if:country,other', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function postalAddressMessages(): array
    {
        return [
            'zip.regex' => $this->country === PostcodeDirectory::GERMANY
                ? 'Deutsche Postleitzahlen haben 5 Stellen (z. B. 83022).'
                : 'Österreichische Postleitzahlen haben 4 Stellen (z. B. 1010). Bei einer Adresse im Ausland bitte zuerst das Land ändern.',
            'zip.max' => 'Die Postleitzahl darf höchstens 10 Zeichen haben.',
            'otherCountry.required_if' => 'Bitte das Land eintragen.',
        ];
    }

    /**
     * Werte für Member bzw. MemberApplication.
     *
     * @return array{zip: ?string, city: ?string, country: string}
     */
    protected function postalAddressValues(): array
    {
        return [
            'zip' => trim($this->zip) ?: null,
            'city' => trim($this->city) ?: null,
            'country' => $this->country === 'other' ? trim($this->otherCountry) : $this->country,
        ];
    }
}
