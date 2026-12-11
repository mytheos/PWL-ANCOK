@php
    $teamSlug = \Illuminate\Support\Str::slug($teamName);
    $crest = match ($teamSlug) {
        'persija', 'persija-jakarta' => 'persija',
        'persib', 'persib-bandung' => 'persib',
        'indonesia', 'timnas-indonesia' => 'indonesia',
        'jepang', 'japan' => 'jepang',
        'arema', 'arema-fc' => 'arema',
        'persebaya', 'persebaya-surabaya' => 'persebaya',
        default => null,
    };
@endphp

@if($crest)
    <img class="at-fixture-crest" src="{{ asset('images/team-crests/'.$crest.'.svg') }}" width="32" height="32"
        alt="" decoding="async">
@else
    @php($crestColor = preg_match('/^#[\da-f]{6}$/iD', $teamColor ?? '') ? $teamColor : '#6c7484')
    <span class="at-fixture-crest at-fixture-crest--initials" aria-hidden="true" style="--crest-color: {{ $crestColor }}">
        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($teamShort, 0, 3)) }}
    </span>
@endif
