<div class="space-y-6">

    <div>
        <h2 class="text-2xl font-bold tracking-tight">
            Templates
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Texte für Vorschreibungen,
            Rundschreiben und Dokumente verwalten.
        </p>
    </div>


    @include('partials.flash-messages')


    <div class="mb-6">
        <label class="mb-1 block text-sm font-medium text-slate-700">
            Template auswählen
        </label>

        <select
            wire:model.live="selectedTemplateID"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
        >
            @foreach($templates as $template)
                <option value="{{ $template->templateID }}">
                    {{ $template->name }}
                </option>
            @endforeach
        </select>
    </div>


    @if($selectedTemplateID)
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-4">

                <h3 class="font-semibold">
                    Template bearbeiten
                </h3>

            </div>


            <div class="space-y-6 p-6">

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Bezeichnung
                    </label>

                    <input
                        type="text"
                        wire:model="name"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >
                </div>


                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Betreff
                    </label>

                    <input
                        type="text"
                        wire:model="subject"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                    >
                </div>


                @if($this->selectedTemplate()?->isFeeLetter())
                    <div wire:key="date-align-{{ $selectedTemplateID }}">
                        <label for="date-align" class="mb-1 block text-sm font-medium">Position von Ort und Datum im Brief</label>
                        <select id="date-align" wire:model="dateAlign" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-64">
                            @foreach(\App\Models\Template::ALIGNMENTS as $align => $label)
                                <option value="{{ $align }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('dateAlign') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <fieldset
                        wire:key="subject-style-{{ $selectedTemplateID }}"
                        x-data="{ style: $wire.entangle('subjectStyle') }"
                        class="space-y-4 rounded-lg border border-slate-200 p-4"
                    >
                        <legend class="px-1 text-sm font-medium">Darstellung des Betreffs im Brief</legend>

                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" x-model="style.show" class="rounded border-slate-300">
                            Betreff im Brief anzeigen
                        </label>

                        <div x-show="style.show" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label for="subject-size" class="mb-1 block text-sm text-slate-600">Schriftgröße</label>
                                    <select id="subject-size" x-model.number="style.size" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        @foreach(\App\Models\Template::SUBJECT_SIZES as $size)
                                            <option value="{{ $size }}">{{ $size }} pt</option>
                                        @endforeach
                                    </select>
                                    @error('subjectStyle.size') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="subject-align" class="mb-1 block text-sm text-slate-600">Ausrichtung</label>
                                    <select id="subject-align" x-model="style.align" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        @foreach(\App\Models\Template::ALIGNMENTS as $align => $label)
                                            <option value="{{ $align }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('subjectStyle.align') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="subject-color" class="mb-1 block text-sm text-slate-600">Schriftfarbe</label>
                                    <div class="flex items-center gap-2">
                                        <input id="subject-color" type="color" x-model="style.color" class="h-9 w-14 cursor-pointer rounded border border-slate-300">
                                        <span class="font-mono text-sm text-slate-500" x-text="style.color"></span>
                                    </div>
                                    @error('subjectStyle.color') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <span class="mb-1 block text-sm text-slate-600">Schriftstil</span>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                        <label class="flex items-center gap-2"><input type="checkbox" x-model="style.bold" class="rounded border-slate-300"> Fett</label>
                                        <label class="flex items-center gap-2"><input type="checkbox" x-model="style.italic" class="rounded border-slate-300"> Kursiv</label>
                                        <label class="flex items-center gap-2"><input type="checkbox" x-model="style.underline" class="rounded border-slate-300"> Unterstrichen</label>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="break-words rounded-lg border border-dashed border-slate-300 bg-white px-4 py-3"
                                x-text="$wire.subject || @js($this->selectedTemplate()->defaultFeeSubject())"
                                :style="{
                                    fontSize: style.size + 'pt',
                                    fontWeight: style.bold ? 'bold' : 'normal',
                                    fontStyle: style.italic ? 'italic' : 'normal',
                                    textDecoration: style.underline ? 'underline' : 'none',
                                    color: style.color,
                                    textAlign: style.align,
                                }"
                            ></div>
                        </div>

                        <p class="text-xs text-slate-500">
                            Die E-Mail zum Schreiben verwendet denselben Betreff, auch wenn er im Brief ausgeblendet ist.
                            Die PDF-Vorschau zeigt den zuletzt gespeicherten Stand.
                        </p>
                    </fieldset>
                @endif


                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Text
                    </label>

                    <div
                        wire:key="template-editor-{{ $selectedTemplateID }}"
                        x-data="templateEditor(@entangle('bodyHtml'))"
                        wire:ignore
                        class="space-y-3"
                    >
                        <div
                            x-ref="editor"
                            class="min-h-[320px] bg-white"
                        ></div>
                    </div>
                </div>


                <div class="rounded-lg bg-slate-50 p-4">

                    <div class="mb-2 text-sm font-semibold">
                        Verfügbare Platzhalter
                    </div>

                    <div class="flex flex-wrap gap-2 text-xs">

                        @foreach($this->availablePlaceholders() as $placeholder)

                            <code class="rounded border border-slate-200 bg-white px-2 py-1">
                                {{ $placeholder }}
                            </code>

                        @endforeach

                    </div>

                    @if($this->selectedTemplate()?->isMailOnly())
                        <p class="mt-3 text-xs text-slate-500">
                            Diese Vorlage ist der Text einer E-Mail. Die Buttons (Mitgliederbereich, WhatsApp-Community
                            bzw. Passwort festlegen und Anmeldung) fügt VEMA automatisch unter dem Text an.
                        </p>
                    @endif

                </div>

            </div>


            <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">

                <button
                    type="button"
                    wire:click="save"
                    class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white"
                >
                    Template speichern
                </button>

                @unless($this->selectedTemplate()?->isMailOnly())
                    <a
                        href="{{ route('templates.preview', $selectedTemplateID) }}"
                        target="_blank"
                        class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        PDF Vorschau
                    </a>
                @endunless

            </div>

        </section>
    @else
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center text-sm text-slate-600">
            Es sind noch keine Vorlagen vorhanden.
        </div>
    @endif




</div>
