{{--
    Betreff einer Vorschreibung oder Erinnerung: Text und Darstellung kommen
    aus dem Template. Erwartet $template, $entry und bei Erinnerungen $reminderLevel.
--}}
@if($template->subjectStyle()['show'])
    <div style="margin-top: 2mm; margin-bottom: 3mm; line-height: 1.25; {{ $template->subjectCss() }}">
        {{ app(\App\Services\TemplateRendererService::class)->membershipFeeSubject($template, $entry, $reminderLevel ?? null) }}
    </div>
@endif
