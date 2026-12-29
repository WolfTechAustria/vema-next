<?php

namespace App\Livewire\Members;

use App\Livewire\Concerns\EditsPostalAddress;
use App\Models\Member;
use App\Models\MemberEmail;
use App\Models\MemberPhone;
use App\Models\Skill;
use App\Services\ActivityLogger;
use App\Services\MemberFields;
use App\Services\StaffLoginEmail;
use Livewire\Component;

class Edit extends Component
{
    use EditsPostalAddress;

    public Member $member;

    public string $name = '';

    public string $surname = '';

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

    public function mount(Member $member): void
    {
        $this->member = $member;

        $this->name = $member->name ?? '';
        $this->surname = $member->surname ?? '';
        $this->dateOfBirth = $member->dateOfBirth?->format('Y-m-d');
        $this->dateOfJoin = $member->dateOfJoin?->format('Y-m-d');
        $this->street = $member->street ?? '';
        $this->fillPostalAddress($member->zip, $member->city, $member->country);
        $this->competitionMember = (bool) $member->competitionMember;
        $this->supportingMember = (bool) $member->supportingMember;

        $this->emails = $member->emails
            ->map(fn ($email) => [
                'id' => $email->getKey(),
                'email' => $email->email,
            ])
            ->values()
            ->toArray();

        $this->phones = $member->phones
            ->map(fn ($phone) => [
                'id' => $phone->getKey(),
                'phoneCategory' => (int) $phone->phoneCategory,
                'phoneNumber' => $phone->phoneNumber,
            ])
            ->values()
            ->toArray();

        $this->customFields = app(MemberFields::class)->formValues($member);

        $this->selectedSkills = $member->skills
            ->pluck('skillID')
            ->map(fn ($skillID) => (string) $skillID)
            ->values()
            ->all();
    }

    protected function rules(): array
    {
        return [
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

    protected function messages(): array
    {
        return $this->postalAddressMessages();
    }

    public function addEmail(): void
    {
        $this->emails[] = [
            'id' => null,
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
            'id' => null,
            'phoneCategory' => 1,
            'phoneNumber' => '',
        ];
    }

    public function removePhone(int $index): void
    {
        unset($this->phones[$index]);
        $this->phones = array_values($this->phones);
    }

    public function save()
    {
        $validated = $this->validate();

        $before = $this->member->activitySnapshot();

        $this->member->update([
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'dateOfBirth' => $validated['dateOfBirth'] ?: null,
            'dateOfJoin' => $validated['dateOfJoin'] ?: null,
            'street' => $validated['street'] ?: null,
            ...$this->postalAddressValues(),
            'competitionMember' => $validated['competitionMember'],
            'supportingMember' => $validated['supportingMember'],
        ]);

        $emailsBefore = app(StaffLoginEmail::class)->memberEmails($this->member);

        $this->syncEmails();
        $this->syncPhones();

        $loginEmails = app(StaffLoginEmail::class)->syncFromMember($this->member, $emailsBefore);

        $this->member->skills()->sync(
            array_map('intval', $this->selectedSkills)
        );

        app(MemberFields::class)->save($this->member, $this->customFields);

        ActivityLogger::log(
            'member.updated',
            'Mitglied "'.$this->member->full_name.'" (#'.$this->member->memberID.') wurde geändert.',
            'Member',
            $this->member->memberID,
            ActivityLogger::changes($before, $this->member->activitySnapshot(), Member::activityLabels())
        );

        session()->flash('success', trim('Mitglied wurde gespeichert. '.implode(' ', $loginEmails['changed'])));

        if ($loginEmails['warnings'] !== []) {
            session()->flash('warning', implode(' ', $loginEmails['warnings']));
        }

        return $this->redirectRoute(
            'members.show',
            ['member' => $this->member->memberID],
            navigate: true
        );
    }

    protected function syncEmails(): void
    {
        $existingIds = collect($this->emails)
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $query = MemberEmail::query()
            ->where('memberID', $this->member->memberID);

        if (empty($existingIds)) {
            $query->delete();
        } else {
            $query
                ->whereNotIn(
                    (new MemberEmail)->getKeyName(),
                    $existingIds
                )
                ->delete();
        }

        foreach ($this->emails as $email) {

            if (! empty($email['id'])) {

                MemberEmail::query()
                    ->where('memberID', $this->member->memberID)
                    ->whereKey($email['id'])
                    ->update([
                        'email' => $email['email'],
                    ]);

            } else {

                MemberEmail::create([
                    'memberID' => $this->member->memberID,
                    'email' => $email['email'],
                ]);

            }
        }
    }

    protected function syncPhones(): void
    {
        $existingIds = collect($this->phones)
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $query = MemberPhone::query()
            ->where('memberID', $this->member->memberID);

        if (empty($existingIds)) {
            $query->delete();
        } else {
            $query
                ->whereNotIn(
                    (new MemberPhone)->getKeyName(),
                    $existingIds
                )
                ->delete();
        }

        foreach ($this->phones as $phone) {
            if (! empty($phone['id'])) {
                MemberPhone::query()
                    ->where('memberID', $this->member->memberID)
                    ->whereKey($phone['id'])
                    ->update([
                        'phoneCategory' => $phone['phoneCategory'],
                        'phoneNumber' => $phone['phoneNumber'],
                    ]);
            } else {
                MemberPhone::create([
                    'memberID' => $this->member->memberID,
                    'phoneCategory' => $phone['phoneCategory'],
                    'phoneNumber' => $phone['phoneNumber'],
                ]);
            }
        }
    }

    public function render()
    {
        return view('livewire.members.edit', [
            'skills' => Skill::where('active', true)->orderBy('name')->get(),
            'customFieldDefinitions' => app(MemberFields::class)->fields(),
        ])
            ->layout('layouts.app', [
                'title' => 'Mitglied bearbeiten | VEMA',
                'heading' => 'Mitglied bearbeiten',
            ]);
    }
}
