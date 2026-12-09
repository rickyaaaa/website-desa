@props(['profile', 'officials'])
@php
    $partners = $officials->get('mitra', collect())->values();
    $units = collect(\App\Enums\OfficialUnit::cases())
        ->filter(fn ($unit) => $unit !== \App\Enums\OfficialUnit::Partner && $officials->get($unit->value, collect())->isNotEmpty());
    // Mitra dibagi ke kiri dan kanan Kepala Desa seperti bagan resmi.
    $sides = [$partners->filter(fn ($item, $index) => $index % 2 === 0), $partners->filter(fn ($item, $index) => $index % 2 === 1)];
@endphp
<div class="org-chart">
    <div class="org-chart__top">
        <div class="org-chart__person org-chart__head">
            @if ($profile->head_photo_path)
                <img src="{{ asset('storage/'.$profile->head_photo_path) }}" alt="Foto Kepala Desa" width="176" height="176" loading="lazy">
            @endif
            <div><strong>{{ $profile->head_name ?: 'Belum tersedia' }}</strong><span>Kepala Desa</span></div>
        </div>
        @foreach ($sides as $side => $members)
            @if ($members->isNotEmpty())
                <ul @class(['org-chart__partners', 'org-chart__partners--right' => $side === 1])>
                    @foreach ($members as $official)<li><x-public.org-person :official="$official" /></li>@endforeach
                </ul>
            @endif
        @endforeach
    </div>
    @if ($units->isNotEmpty())
        <div class="org-chart__units" style="--org-units: {{ $units->count() }}">
            @foreach ($units as $unit)
                <div class="org-chart__unit">
                    <h3>{{ $unit->label() }}</h3>
                    <ul>
                        @foreach ($officials->get($unit->value) as $official)<li><x-public.org-person :official="$official" /></li>@endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif
</div>
