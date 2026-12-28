{{--
    Vorschau (Entwurf) bzw. Ansicht (versendet): links die Empfänger, rechts
    das Schreiben genau so, wie die gewählte Person es bekommt.
--}}
<div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-2 sm:p-4" wire:key="circular-preview">

    <div class="flex h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">

        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-4 py-4 sm:px-6">
            <div class="min-w-0">
                <h3 class="truncate text-lg font-semibold text-slate-900">
                    {{ $preview['circular']->title ?: 'Vorschau' }}
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                    @if($preview['status'])
                        <span class="mr-1 inline-flex rounded-full px-2 py-0.5 font-semibold {{ $preview['status']->badgeClasses() }}">
                            {{ $preview['status']->label() }}
                        </span>
                    @else
                        Vorschau – noch nicht gespeichert.
                    @endif

                    Betreff: {{ $preview['circular']->subject ?: '–' }}
                </p>
            </div>

            <button
                type="button"
                wire:click="closePreview"
                class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100"
            >
                Schließen
            </button>
        </div>


        @if($preview['unknownPlaceholders'] !== [])
            <div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:px-6">
                Diese Platzhalter werden nicht ersetzt und stehen so im Rundschreiben:
                <strong>{{ implode(', ', $preview['unknownPlaceholders']) }}</strong>
            </div>
        @endif


        <div class="flex min-h-0 flex-1 flex-col md:flex-row">

            {{-- Empfänger und Anhänge --}}
            <div class="max-h-44 shrink-0 overflow-y-auto border-b border-slate-200 bg-slate-50 md:max-h-none md:w-72 md:border-b-0 md:border-r">

                <div class="px-4 pb-1 pt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    @if($preview['isExample'])
                        Beispiel (noch kein Empfänger gewählt)
                    @else
                        Empfänger ({{ $preview['recipients']->count() }})
                    @endif
                </div>

                @forelse($preview['recipients'] as $key => $recipient)
                    <button
                        type="button"
                        wire:key="preview-recipient-{{ $key }}"
                        wire:click="selectPreviewRecipient('{{ $key }}')"
                        class="block w-full px-4 py-2 text-left hover:bg-slate-100 {{ $previewRecipient === $key ? 'bg-white font-semibold' : '' }}"
                    >
                        <span class="block truncate text-sm text-slate-800">{{ $recipient->display_name }}</span>

                        <span class="block truncate text-xs font-normal text-slate-500">
                            {{ $recipient->delivery_method === 'post' ? 'Post' : $recipient->email }}
                        </span>

                        @if($recipient->sent_at)
                            <span class="block text-xs font-normal text-emerald-700">
                                versendet {{ $recipient->sent_at->format('d.m.Y H:i') }}
                            </span>
                        @elseif($preview['status'] && $preview['status'] !== \App\Enums\CircularStatus::Draft)
                            <span class="block text-xs font-normal text-amber-700">offen</span>
                        @endif
                    </button>
                @empty
                    <p class="px-4 py-2 text-sm text-slate-500">Keine Empfänger vorhanden.</p>
                @endforelse

                @if($preview['circular']->exists)
                    @if($preview['circular']->attachments->isNotEmpty())
                        <div class="border-t border-slate-200 px-4 py-3">
                            <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Anhänge</div>

                            @foreach($preview['circular']->attachments as $attachment)
                                <a
                                    href="{{ route('circular-attachments.show', $attachment) }}"
                                    target="_blank"
                                    class="block truncate text-sm text-blue-700 hover:underline"
                                >
                                    {{ $attachment->file_name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                @elseif($existingAttachments !== [] || $attachments !== [])
                    <div class="border-t border-slate-200 px-4 py-3">
                        <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Anhänge</div>

                        @foreach([...array_column($existingAttachments, 'file_name'), ...array_map(fn ($file) => $file->getClientOriginalName(), $attachments)] as $fileName)
                            <div class="truncate text-sm text-slate-700">{{ $fileName }}</div>
                        @endforeach
                    </div>
                @endif

            </div>


            {{-- Schreiben --}}
            <div class="flex min-h-0 flex-1 flex-col">

                @if($preview['selected'])
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-2">
                        @if($preview['canEmail'])
                            <button
                                type="button"
                                wire:click="$set('previewMode', 'email')"
                                class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $preview['mode'] === 'email' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700' }}"
                            >
                                E-Mail
                            </button>
                        @endif

                        @if($preview['selected']->member)
                            <button
                                type="button"
                                wire:click="$set('previewMode', 'post')"
                                class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $preview['mode'] === 'post' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700' }}"
                            >
                                Brief (PDF)
                            </button>
                        @endif

                        @if($preview['mode'] === 'email' && $preview['household']->count() > 1)
                            <span class="text-xs text-slate-500">
                                Eine gemeinsame E-Mail an {{ $preview['household']->map->display_name->implode(', ') }}
                            </span>
                        @endif

                        @if($preview['letterUrl'])
                            <a href="{{ $preview['letterUrl'] }}" target="_blank" class="ml-auto text-sm text-blue-700 hover:underline">
                                In neuem Tab öffnen
                            </a>
                        @endif
                    </div>

                    @if($preview['emailHtml'] !== null)
                        <iframe
                            wire:key="preview-email-{{ $previewRecipient }}"
                            title="E-Mail-Vorschau"
                            sandbox
                            srcdoc="{{ $preview['emailHtml'] }}"
                            class="min-h-0 w-full flex-1"
                        ></iframe>
                    @elseif($preview['letterUrl'])
                        <iframe
                            wire:key="preview-letter-{{ $previewRecipient }}"
                            title="Brief-Vorschau"
                            src="{{ $preview['letterUrl'] }}#navpanes=0&view=FitH"
                            class="min-h-0 w-full flex-1"
                        ></iframe>
                    @endif
                @else
                    <p class="p-6 text-sm text-slate-500">
                        Für die Vorschau braucht es mindestens einen Empfänger.
                    </p>
                @endif

            </div>

        </div>


        {{-- Aktionen der Ansicht --}}
        @if($preview['status'] && $preview['status'] !== \App\Enums\CircularStatus::Draft)
            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 sm:px-6">
                <button
                    type="button"
                    wire:click="copyCircular({{ $previewCircularID }})"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Als neuen Entwurf kopieren
                </button>
            </div>
        @endif

    </div>

</div>
