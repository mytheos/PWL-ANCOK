{{-- Hero ringkas: laga aktif, satu tombol, dan pengganti laga. Panggung 3D langsung tampak di bawahnya --}}
<section id="seksi-pertandingan" class="py-4 py-lg-5">
    <div @class(['container', 'at-admin-container' => $previewOnly])>
        <div class="row gx-lg-5 gy-4 align-items-center">
            <div class="col-lg-7">
                @if($previewOnly)
                    <a href="{{ route('admin.matches.index') }}" class="at-footlink small">Kembali ke Kelola Jadwal &amp; Harga</a>
                    <p class="small at-text-2 mt-3 mb-0">Pratinjau stadion · {{ $activeMatch['competition'] }}</p>
                @else
                    <span class="at-tag at-tag--on">{{ $activeMatch['competition'] }}</span>
                @endif

                <h1 class="d-flex flex-wrap align-items-center gap-3 mt-3 mb-0 h3">
                    <span class="d-inline-flex align-items-center gap-3">
                        <span class="at-crest" style="--team: {{ $activeMatch['home_color'] }}" aria-hidden="true">{{ $activeMatch['home_short'] }}</span>
                        {{ $activeMatch['home_team'] }}
                    </span>
                    <span class="at-text-3 fs-6">vs</span>
                    <span class="d-inline-flex align-items-center gap-3">
                        <span class="at-crest" style="--team: {{ $activeMatch['away_color'] }}" aria-hidden="true">{{ $activeMatch['away_short'] }}</span>
                        {{ $activeMatch['away_team'] }}
                    </span>
                </h1>

                <p class="mt-3 mb-0 at-text-2">
                    {{ $activeMatch['kickoff_label'] }} · {{ $activeMatch['stadium_name'] }}, {{ $activeMatch['city'] }}
                </p>

                <a href="#seksi-peta" class="btn btn-accent px-4 mt-4 at-touch-h d-inline-flex align-items-center">{{ $previewOnly ? 'Lihat peta dan 3D' : 'Pilih kursi' }}</a>
            </div>

            <div class="col-lg-5">
                <nav aria-label="Jadwal laga" class="d-grid gap-2">
                    @foreach($state['matches'] as $matchItem)
                        @php $isActive = $matchItem['slug'] === $activeMatch['slug']; @endphp
                        <a
                            href="{{ route('ticketing.stadium', ['pertandingan' => $matchItem['slug']]) }}"
                            class="at-match {{ $isActive ? 'is-active' : '' }}"
                            @if($isActive) aria-current="page" @endif
                        >
                            <span class="text-truncate">
                                <span class="d-block small">{{ $matchItem['home_team'] }} vs {{ $matchItem['away_team'] }}</span>
                                <span class="d-block at-text-3 small text-truncate">{{ $matchItem['kickoff_label'] }}</span>
                            </span>
                            @if($isActive)<span class="small at-accent">Dipilih</span>@endif
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
    </div>
</section>
