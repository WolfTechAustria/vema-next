{{--
    Auswahl der Helfer für alle Plätze eines Termins.
    Erwartet: $event, $volunteers, $externalVolunteers
--}}
@php
    $weekday = $event->duty_date->isoWeekday();
    $requiredSkillID = $event->role?->requiredSkillID;
@endphp

<div class="space-y-2">
    @for($slot = 1; $slot <= $event->required_helpers; $slot++)
        @php
            $assignment = $event->assignments->firstWhere('slot_no', $slot);

            $selectedVolunteerKey = match (true) {
                (bool) $assignment?->memberID => 'member:'.$assignment->memberID,
                (bool) $assignment?->externalContactID => 'external:'.$assignment->externalContactID,
                default => null,
            };
        @endphp

        <div class="flex items-center gap-2">
            <div class="w-14 shrink-0 text-xs font-medium text-slate-400 md:w-16">
                Helfer {{ $slot }}
            </div>

            <select
                wire:key="assignment-{{ $event->eventID }}-{{ $slot }}"
                wire:change="updateAssignment({{ $event->eventID }}, {{ $slot }}, $event.target.value || null)"
                class="w-full min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base md:w-auto md:min-w-60 md:flex-none md:py-2 md:text-sm"
            >
                <option value="">Nicht besetzt</option>

                <optgroup label="Mitglieder">
                    @foreach($volunteers as $volunteer)
                        @php
                            $available = $volunteer->isAvailableOnWeekday($weekday)
                                && $this->memberAvailableForEvent($volunteer->memberID, $event->duty_date)
                                && (! $requiredSkillID || $volunteer->member->skills->contains('skillID', $requiredSkillID));
                            $volunteerKey = 'member:'.$volunteer->memberID;
                        @endphp

                        @if($available || $selectedVolunteerKey === $volunteerKey)
                            <option value="{{ $volunteerKey }}" @selected($selectedVolunteerKey === $volunteerKey)>
                                {{ $volunteer->member->surname }} {{ $volunteer->member->name }}
                            </option>
                        @endif
                    @endforeach
                </optgroup>

                <optgroup label="Externe Helfer">
                    @foreach($externalVolunteers as $volunteer)
                        @php
                            $available = $volunteer->isAvailableOnWeekday($weekday)
                                && (! $requiredSkillID || $volunteer->externalContact->skills->contains('skillID', $requiredSkillID));
                            $volunteerKey = 'external:'.$volunteer->externalContactID;
                        @endphp

                        @if($available || $selectedVolunteerKey === $volunteerKey)
                            <option value="{{ $volunteerKey }}" @selected($selectedVolunteerKey === $volunteerKey)>
                                {{ $volunteer->externalContact->surname }} {{ $volunteer->externalContact->name }}
                                @if($volunteer->externalContact->organization)
                                    – {{ $volunteer->externalContact->organization }}
                                @endif
                            </option>
                        @endif
                    @endforeach
                </optgroup>
            </select>
        </div>
    @endfor
</div>
