<?php

namespace App\Livewire\Members;

use App\Livewire\Concerns\EditsPostalAddress;
use App\Models\Member;
use App\Models\MemberEmail;
use App\Models\MemberPhone;
use App\Models\Skill;
use App\Services\ActivityLogger;
use App\Services\MemberFields;
use App\Services\MembershipFeeEntryService;
use App\Services\MembershipPeriodService;
use App\Services\PlanEntitlements;
use App\Services\WelcomeMailService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class Create extends Component
{
    use EditsPostalAddress;

    public string $name = '';

    public string $surname = '';

    public string $gender = '';

    public ?string $dateOfBirth = null;

    public ?string $dateOfJoin = null;

    public string $street = '';

    public bool $competitionMember = false;

    public bool $supportingMember = false;

    public array $emails = [];

    public array $phones = [];

    public array $selectedSkills = [];

    /** @var array<int, string|bool> Eigene Mitgliederfelder: fieldID => Wert */
    public array $customFields = [];

    public bool $sendWelcomeMail = true;

    public $possibleDuplicates = [];

    public bool $duplicateWarningDismissed = false;

    /**
     * Neue Mitglieder treten in der Regel heute ein (änderbar).
     */
    public function mount(): void
    {
        $this->dateOfJoin = now(config('app.club_timezone'))->toDateString();
        $this->customFields = app(MemberFields::class)->formValues();
    }

    protected function rules(): array
    {
        return [
            'gender' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
            'surname' => ['required', 'string', 'max:100'],
            'dateOfBirth' => ['nullable', 'date'],
            'dateOfJoin' => ['nullable', 'date'],
            'street' => ['nullable', 'string', 'max:255'],
            ...$this->postalAddressRules(),
            'competitionMember' => ['boolean'],
            'supportingMember' => ['boolean'],

            'emails' => ['array'],
            'emails.*.email' => ['required', 'email', 'max:255'],

            'phones' => ['array'],
            'phones.*.phoneCategory' => ['required', 'integer'],
            'phones.*.phoneNumber' => ['required', 'string', 'max:100'],

            'selectedSkills' => ['array'],
            'selectedSkills.*' => ['integer'],

            ...app(MemberFields::class)->rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return app(MemberFields::class)->attributes();
    }

    public function updatedName(): void
    {
        $this->searchForDuplicates();
    }

    public function updatedSurname(): void
    {
        $this->searchForDuplicates();
    }

    private function searchForDuplicates(): void
    {
        $this->duplicateWarningDismissed = false;

        if (strlen($this->name) < 2 || strlen($this->surname) < 2) {
            $this->possibleDuplicates = [];

            return;
        }

        $this->possibleDuplicates = app(MembershipPeriodService::class)
            ->searchInactiveByName($this->name, $this->surname)
            ->all();
    }

    public function dismissDuplicateWarning(): void
    {
        $this->duplicateWarningDismissed = true;
    }

    public function addEmail(): void
    {
        $this->emails[] = [
            'email' => '',
        ];
    }

    public function removeEmail(int $index): void
    {
        unset($this->emails[$index]);
        $this->emails = array_values($this->emails);
    }

    public function addPhone(): void
    {
        $this->phones[] = [
            'phoneCategory' => 1,
            'phoneNumber' => '',
        ];
    }

    public function removePhone(int $index): void
    {
        unset($this->phones[$index]);
        $this->phones = array_values($this->phones);
    }

    public function save(PlanEntitlements $entitlements)
    {
        $validated = $this->validate();

        // Neue Mitglieder sind aktiv — Paketlimit (nur Plattform-Betrieb).
        if (! $entitlements->canAddActiveMember()) {
            $this->addError('memberLimit', $entitlements->memberLimitMessage());

            return null;
        }

        $member = DB::transaction(function () use ($validated) {
            $member = Member::create([
                'gender' => $validated['gender'],
                'name' => $validated['name'],
                'surname' => $validated['surname'],
                'dateOfBirth' => $validated['dateOfBirth'] ?: null,
                'dateOfJoin' => $validated['dateOfJoin'] ?: null,
                'street' => $validated['street'] ?: null,
                ...$this->postalAddressValues(),
                'competitionMember' => $validated['competitionMember'],
                'supportingMember' => $validated['supportingMember'],
            ]);

            app(MembershipPeriodService::class)->openInitialPeriod(
                $member,
                $validated['dateOfJoin'] ?: null
            );

            app(MembershipFeeEntryService::class)->ensureEntriesForMember($member);

            foreach ($this->emails as $email) {
                MemberEmail::create([
                    'memberID' => $member->memberID,
                    'email' => $email['email'],
                ]);
            }

            foreach ($this->phones as $phone) {
                MemberPhone::create([
                    'memberID' => $member->memberID,
                    'phoneCategory' => $phone['phoneCategory'],
                    'phoneNumber' => $phone['phoneNumber'],
                ]);
            }

            $member->skills()->sync(
                array_map('intval', $this->selectedSkills)
            );

            app(MemberFields::class)->save($member, $this->customFields);

            return $member;
        });

        ActivityLogger::log(
            'member.created',
            'Mitglied "'.$member->full_name.'" (#'.$member->memberID.') wurde angelegt.',
            'Member',
            $member->memberID,
            ActivityLogger::created($member->activitySnapshot(), Member::activityLabels())
        );

        $welcomeMailSent = false;

        if ($this->sendWelcomeMail) {
            try {
                $welcomeMailSent = app(WelcomeMailService::class)->sendToMember($member);
            } catch (Throwable $exception) {
                report($exception);

                session()->flash('warning', 'Mitglied wurde angelegt, die Willkommens-E-Mail konnte aber nicht versendet werden.');
            }
        }

        session()->flash('success', $welcomeMailSent
            ? 'Mitglied wurde angelegt und die Willkommens-E-Mail versendet.'
            : 'Mitglied wurde angelegt.');

        return $this->redirectRoute(
            'members.show',
            ['member' => $member->memberID],
            navigate: true
        );
    }

    protected function messages(): array
    {
        return $this->postalAddressMessages();
    }

    public function render()
    {
        return view('livewire.members.create', [
            'skills' => Skill::where('active', true)->orderBy('name')->get(),
            'customFieldDefinitions' => app(MemberFields::class)->fields(),
        ])
            ->layout('layouts.app', [
                'title' => 'Mitglied hinzufügen | VEMA',
                'heading' => 'Mitglied hinzufügen',
            ]);
    }
}
