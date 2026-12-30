<?php

namespace App\Livewire\MemberPortal;

use App\Http\Controllers\MemberImpersonationController;
use App\Livewire\Concerns\EditsPostalAddress;
use App\Models\Member;
use App\Models\MemberAccount;
use App\Models\MemberPhone;
use App\Services\ActivityLogger;
use App\Services\MemberFields;
use App\Services\PersistentLogin;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Profile extends Component
{
    use EditsPostalAddress;

    public string $name = '';

    public string $surname = '';

    public array $phones = [];

    /** @var array<int, string|bool> Im Portal bearbeitbare eigene Felder: fieldID => Wert */
    public array $customFields = [];

    public function mount(): void
    {
        $member = $this->activeMember();

        $member->load('phones');

        $this->name = $member->name ?? '';
        $this->surname = $member->surname ?? '';
        $this->street = $member->street ?? '';
        $this->fillPostalAddress($member->zip, $member->city, $member->country);

        $this->customFields = app(MemberFields::class)->formValues($member, app(MemberFields::class)->portalFields(editableOnly: true));

        $this->phones = $member->phones
            ->map(fn ($phone) => [
                'ID' => $phone->ID,
                'phoneCategory' => (int) $phone->phoneCategory,
                'phoneNumber' => $phone->phoneNumber ?? '',
            ])
            ->values()
            ->all();
    }

    public function addPhone(): void
    {
        $this->phones[] = [
            'ID' => null,
            'phoneCategory' => 1,
            'phoneNumber' => '',
        ];
    }

    public function removePhone(int $index): void
    {
        if (! isset($this->phones[$index])) {
            return;
        }

        $member = $this->activeMember();

        $phoneID = $this->phones[$index]['ID'] ?? null;

        if ($phoneID) {
            MemberPhone::query()
                ->where('ID', $phoneID)
                ->where('memberID', $member->memberID)
                ->delete();
        }

        unset($this->phones[$index]);

        $this->phones = array_values($this->phones);
    }

    public function saveProfile(): void
    {
        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'surname' => [
                'required',
                'string',
                'max:255',
            ],

            'street' => [
                'required',
                'string',
                'max:255',
            ],

            ...$this->postalAddressRules(required: true),

            'phones' => [
                'array',
            ],

            'phones.*.ID' => [
                'nullable',
                'integer',
            ],

            'phones.*.phoneCategory' => [
                'required',
                'integer',
                'between:1,6',
            ],

            'phones.*.phoneNumber' => [
                'nullable',
                'string',
                'max:100',
            ],

            ...app(MemberFields::class)->rules(fields: app(MemberFields::class)->portalFields(editableOnly: true)),
        ], $this->postalAddressMessages(), app(MemberFields::class)->attributes());

        $member = $this->activeMember();

        $before = $member->activitySnapshot();

        /*
         * Stammdaten speichern
         */
        $member->update([
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'street' => trim($validated['street']),
            ...$this->postalAddressValues(),
        ]);

        /*
         * Telefonnummern speichern
         */
        foreach ($validated['phones'] as $index => $phoneData) {
            $phoneNumber = trim($phoneData['phoneNumber'] ?? '');

            /*
             * Leere neue Telefonnummern ignorieren.
             */
            if ($phoneNumber === '') {
                continue;
            }

            $phoneID = $phoneData['ID'] ?? null;

            /*
             * Bestehende Telefonnummer aktualisieren.
             */
            if ($phoneID) {
                MemberPhone::query()
                    ->where('ID', $phoneID)
                    ->where('memberID', $member->memberID)
                    ->update([
                        'phoneCategory' => $phoneData['phoneCategory'],
                        'phoneNumber' => $phoneNumber,
                    ]);

                continue;
            }

            /*
             * Neue Telefonnummer erstellen.
             */
            $phone = MemberPhone::create([
                'memberID' => $member->memberID,
                'phoneCategory' => $phoneData['phoneCategory'],
                'phoneNumber' => $phoneNumber,
            ]);

            /*
             * Neue Datenbank-ID zurück ins Livewire-Array schreiben.
             */
            $this->phones[$index]['ID'] = $phone->ID;
            $this->phones[$index]['phoneNumber'] = $phoneNumber;
        }

        // Nur Felder, die Mitglieder im Portal bearbeiten dürfen.
        app(MemberFields::class)->save($member, $this->customFields, app(MemberFields::class)->portalFields(editableOnly: true));

        $changes = ActivityLogger::changes($before, $member->fresh()->activitySnapshot(), Member::activityLabels());

        if ($changes !== []) {
            ActivityLogger::log(
                'portal.profile_updated',
                'Mitglied "'.$member->full_name.'" (#'.$member->memberID.') hat seine Stammdaten im Mitgliederbereich geändert.',
                'Member',
                $member->memberID,
                $changes
            );
        }

        session()->flash(
            'success',
            'Deine Stammdaten wurden gespeichert.'
        );
    }

    /**
     * Nach einem verlorenen Handy: Nur dieses Gerät bleibt angemeldet.
     */
    public function logoutOtherDevices(PersistentLogin $persistentLogin): void
    {
        $account = Auth::guard('member')->user();

        abort_unless($account instanceof MemberAccount, 403);
        abort_if(session()->has(MemberImpersonationController::SESSION_KEY), 403);

        $persistentLogin->logoutOtherDevices($account);

        ActivityLogger::log(
            'portal.other_devices_logged_out',
            'Mitglied "'.$account->email.'" hat sich auf allen anderen Geräten abgemeldet.',
            'MemberAccount',
            $account->accountID
        );

        session()->flash('success', 'Alle anderen Geräte sind abgemeldet.');

        $this->redirectRoute('member.profile');
    }

    private function activeMember(): Member
    {
        $account = Auth::guard('member')->user();

        abort_unless(
            $account,
            403
        );

        $memberID = session('active_member_id');

        abort_unless(
            $memberID,
            403,
            'Kein Mitgliederprofil ausgewählt.'
        );

        /*
         * Wichtig:
         *
         * Das ausgewählte Mitglied muss aktiv sein UND die
         * Login-E-Mail des Accounts muss beim Mitglied in
         * tb_email hinterlegt sein.
         *
         * Dadurch kann nicht einfach eine fremde memberID
         * in die Session geschrieben werden.
         */
        return Member::query()
            ->where('memberID', $memberID)
            ->where('active', true)
            ->whereHas('emails', function ($query) use ($account) {
                $query->where('email', $account->email);
            })
            ->firstOrFail();
    }

    public function render()
    {
        $account = Auth::guard('member')->user();

        abort_unless(
            $account,
            403
        );

        $member = $this->activeMember()
            ->load([
                'emails',
                'phones',
            ]);

        return view(
            'livewire.member-portal.profile',
            [
                'account' => $account,
                'member' => $member,
                'portalFields' => app(MemberFields::class)->portalFields(),
                'portalFieldValues' => app(MemberFields::class)->displayValues($member, app(MemberFields::class)->portalFields()),
            ]
        )->layout('layouts.app', [
            'title' => 'Mein Profil | VEMA',
            'heading' => 'Mein Profil',
        ]);
    }
}
