@extends('layouts.app')
@section('title', 'Peta kerawanan')
@section('content')
    @php
        $total = $data['meta']['total'];
        $kmCounts = $data['metrics']['kmeans']['counts'];
    @endphp

    <section class="map-viewport" aria-label="Peta interaktif monitoring kerawanan banjir Kabupaten Tuban">
        <h1 class="visually-hidden">Peta monitoring kerawanan banjir Kabupaten Tuban</h1>
        <div id="flood-map" aria-label="Kanvas peta sebaran {{ number_format($total, 0, ',', '.') }} titik sampel Tuban"></div>

        <div class="hud-top-left">
            <div class="map-command-bar map-dock">
                <div class="map-search-wrap">
                    <x-icon name="search" />
                    <input
                        id="map-search"
                        class="map-search-input"
                        type="search"
                        placeholder="Cari ID titik atau lahan..."
                        autocomplete="off"
                        aria-label="Cari ID titik sampel atau penggunaan lahan"
                        aria-controls="search-results"
                        aria-expanded="false"
                    >
                </div>
                <button
                    type="button"
                    class="filter-toggle-btn"
                    id="filter-toggle"
                    aria-controls="filter-sheet"
                    aria-expanded="true"
                >
                    <x-icon name="sliders" />
                    <span>Filter</span>
                    <span class="filter-badge-count" id="filter-badge-count" hidden>0</span>
                </button>
                <div class="search-results" id="search-results" role="listbox" aria-label="Hasil pencarian titik" hidden></div>
            </div>

            <aside class="filter-sheet map-dock" id="filter-sheet" aria-label="Filter peta kerawanan">
                <div class="sheet-section">
                    <div class="sheet-head">
                        <span>Tingkat kerawanan</span>
                        <span class="sheet-visible-count"><strong id="visible-count-mobile">{{ number_format($total, 0, ',', '.') }}</strong> titik</span>
                        <span class="sheet-method-label" id="rail-method-label">K-Means</span>
                    </div>
                    <div class="tier-filter-list">
                        @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                            @php $slug = strtolower($tier); @endphp
                            <label class="tier-check" data-tier="{{ $tier }}">
                                <input type="checkbox" name="map-risk" value="{{ $tier }}" checked>
                                <span class="tier-indicator" aria-hidden="true"><x-icon name="check" /></span>
                                <span class="risk-mark risk-mark-{{ $slug }}" aria-hidden="true"></span>
                                <span>{{ $tier }}</span>
                                <span class="tier-check-count" data-tier-count="{{ $tier }}">{{ number_format($kmCounts[$tier], 0, ',', '.') }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="sheet-section">
                    <label class="sheet-head" for="map-landuse">Penggunaan lahan</label>
                    <select id="map-landuse" class="sheet-select">
                        <option value="">Semua lahan ({{ count($data['meta']['landuses']) }})</option>
                        @foreach ($data['meta']['landuses'] as $landuse)
                            <option value="{{ $landuse }}">{{ $landuse }}</option>
                        @endforeach
                    </select>

                    <div class="rail-check-stack">
                        <label class="rail-toggle">
                            <span>
                                Zona transisi FCM
                                <small>Kepastian &lt; 85% ({{ number_format($data['metrics']['transitions'], 0, ',', '.') }} titik)</small>
                            </span>
                            <input class="switch-input" id="transition-only" type="checkbox">
                        </label>
                        <label class="rail-toggle">
                            <span>
                                Titik beda kategori
                                <small>K-Means != FCM ({{ number_format($data['metrics']['disagreement_count'], 0, ',', '.') }} titik)</small>
                            </span>
                            <input class="switch-input" id="disagree-only" type="checkbox">
                        </label>
                    </div>

                    <div class="sheet-footer">
                        <button type="button" class="sheet-reset-btn" id="reset-filters">
                            <x-icon name="reset" />
                            <span>Reset filter</span>
                        </button>
                        <a class="sheet-reset-btn" href="{{ route('comparison') }}">
                            <span>{{ number_format($data['metrics']['agreement'], 2, ',', '.') }}% sepakat</span>
                            <x-icon name="arrow-right" />
                        </a>
                    </div>

                    <div class="mobile-only-tools" aria-label="Kontrol peta ringkas">
                        <button type="button" class="tool-btn" data-basemap="clean" aria-pressed="true">Ringkas</button>
                        <button type="button" class="tool-btn" data-basemap="osm" aria-pressed="false">Jalan OSM</button>
                        <button type="button" class="tool-btn" data-reset-map>
                            <x-icon name="frame" />
                            <span>Pusatkan</span>
                        </button>
                        <a class="tool-btn" href="{{ route('export') }}" id="map-export-mobile" download="kerawanan-banjir-tuban.csv">
                            <x-icon name="download" />
                            <span>Unduh CSV</span>
                        </a>
                    </div>
                </div>
            </aside>
        </div>

        <div class="hud-top-right">
            <div class="method-switch" id="method-switch" role="group" aria-label="Pilih metode klasterisasi">
                <span class="seg-thumb" aria-hidden="true"></span>
                <button type="button" data-method="kmeans" aria-pressed="true">K-Means</button>
                <button type="button" data-method="fcm" aria-pressed="false">Fuzzy C-Means</button>
            </div>

            <div class="tool-dock map-dock" role="toolbar" aria-label="Alat tampilan peta">
                <button type="button" class="tool-btn" data-basemap="clean" aria-pressed="true">Ringkas</button>
                <button type="button" class="tool-btn" data-basemap="osm" aria-pressed="false">Jalan OSM</button>
                <span class="tool-divider" aria-hidden="true"></span>
                <button type="button" class="tool-btn" id="reset-map" data-reset-map title="Pusatkan ke wilayah Kabupaten Tuban">
                    <x-icon name="frame" />
                    <span class="tool-label-hide">Pusatkan</span>
                </button>
                <a class="tool-btn" href="{{ route('export') }}" id="map-export" download="kerawanan-banjir-tuban.csv" title="Unduh titik sesuai filter aktif">
                    <x-icon name="download" />
                    <span class="tool-label-hide">Unduh CSV</span>
                </a>
            </div>
        </div>

        <aside class="inspector-drawer map-dock" id="point-detail" aria-live="polite" aria-label="Rincian titik koordinat terpilih"></aside>

        <div class="hud-bottom-left">
            <div class="telemetry-dock map-dock" aria-label="Ringkasan proporsi titik aktif">
                <div class="proportion-bar" role="img" aria-label="Diagram batang proporsi kategori kerawanan">
                    @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                        @php $pct = ($kmCounts[$tier] / $total) * 100; @endphp
                        <span
                            class="seg-{{ strtolower($tier) }}"
                            id="seg-{{ strtolower($tier) }}"
                            style="width: {{ number_format($pct, 4, '.', '') }}%"
                            title="{{ $tier }}: {{ number_format($kmCounts[$tier], 0, ',', '.') }} titik ({{ number_format($pct, 1, ',', '.') }}%)"
                        ></span>
                    @endforeach
                </div>

                <div class="telemetry-row">
                    <span class="tele-item">
                        <strong id="visible-count">{{ number_format($total, 0, ',', '.') }}</strong>
                        <span>/ {{ number_format($total, 0, ',', '.') }} titik</span>
                    </span>
                    <span class="tele-sep" aria-hidden="true"></span>
                    @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                        @php
                            $slug = strtolower($tier);
                            $pct = ($kmCounts[$tier] / $total) * 100;
                        @endphp
                        <span class="tele-item">
                            <span class="risk-mark risk-mark-{{ $slug }}" aria-hidden="true"></span>
                            <span>{{ $tier }}</span>
                            <strong id="count-{{ $slug }}">{{ number_format($kmCounts[$tier], 0, ',', '.') }}</strong>
                            <span class="tele-pct" id="percent-{{ $slug }}">{{ number_format($pct, 1, ',', '.') }}%</span>
                        </span>
                    @endforeach
                    <span class="tele-sep" aria-hidden="true"></span>
                    <span class="tele-coords" id="map-cursor" aria-hidden="true">-6.96000, 111.90000</span>
                    <button
                        type="button"
                        class="btn-icon"
                        popovertarget="map-info-popover"
                        aria-label="Catatan interpretasi peta"
                        title="Catatan interpretasi peta"
                    >
                        <x-icon name="info" />
                    </button>
                </div>
            </div>
        </div>

        <div class="info-popover" id="map-info-popover" popover="auto">
            <strong>Peta kerawanan spasial, bukan prakiraan cuaca.</strong>
            <p>Klasterisasi Kabupaten Tuban ({{ $data['meta']['crs'] }} ke WGS 84) memakai lima parameter fisik tanpa label kejadian banjir historis. Kategori rendah menunjukkan kondisi fisik relatif lebih aman dibanding klaster lain, bukan jaminan bebas banjir.</p>
            <a class="btn-link" href="{{ route('comparison') }}">
                <span>Buka evaluasi model ({{ number_format($data['metrics']['agreement'], 2, ',', '.') }}% sepakat)</span>
                <x-icon name="arrow-right" />
            </a>
        </div>

        <div class="map-hover-tip" id="map-hover-tip" hidden aria-hidden="true"></div>
        <div class="map-status-banner" id="map-loading" role="status">Memuat {{ number_format($total, 0, ',', '.') }} titik sampel...</div>
    </section>
@endsection

@push('scripts')
    @php
        $mapConfig = [
            'pointsUrl' => route('points'),
            'exportUrl' => route('export'),
            'datasetUrl' => route('dataset'),
            'pointId' => request('titik'),
            'initialMethod' => in_array(request('method'), ['kmeans', 'fcm'], true) ? request('method') : 'kmeans',
            'initialTransition' => request()->boolean('transition'),
            'initialDisagree' => request()->boolean('disagree'),
            'bounds' => $data['meta']['bounds'],
        ];
    @endphp
    <script type="application/json" id="map-config">@json($mapConfig)</script>
@endpush
