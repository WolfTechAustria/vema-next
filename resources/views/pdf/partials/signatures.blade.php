{{--
    Unterschriften aus den Vereinseinstellungen: die erste links, die zweite
    rechts. Der Abstand zwischen Funktion und Name ist fest; ein größeres Bild
    ragt mittig darüber hinaus und liegt ohne weißen Hintergrund über dem Text.
--}}
@php
    $signatories = app(\App\Services\ClubBranding::class)->signatories();
    $columnWidth = \App\Services\ClubBranding::MAX_SIGNATURE_WIDTH;
    $lineHeight = 4;
    $gap = \App\Services\ClubBranding::SIGNATURE_GAP;
@endphp

@if(count($signatories) > 0)
    <div style="position: relative; height: {{ 2 * $lineHeight + $gap }}mm; margin-top: 12mm; page-break-inside: avoid; font-size: 8.5pt; line-height: 1.18;">
        @foreach($signatories as $signatory)
            @php($column = $loop->first ? 'left: 0; text-align: left;' : 'right: 0; text-align: right;')

            <div style="position: absolute; top: 0; width: {{ $columnWidth }}mm; {{ $column }}">{{ $signatory['title'] }}</div>

            @if($signatory['name'] !== '')
                <div style="position: absolute; top: {{ $lineHeight + $gap }}mm; width: {{ $columnWidth }}mm; {{ $column }}">({{ $signatory['name'] }})</div>
            @endif

            @if($signatory['image'])
                <img
                    src="{{ $signatory['image']['path'] }}"
                    style="position: absolute; top: {{ round($lineHeight + ($gap - $signatory['image']['height']) / 2, 2) }}mm; {{ $loop->first ? 'left' : 'right' }}: 0; width: {{ $signatory['image']['width'] }}mm; height: {{ $signatory['image']['height'] }}mm;"
                >
            @endif
        @endforeach
    </div>
@endif
