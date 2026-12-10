@extends('layouts.app')
@section('title', 'Perbandingan model')
@section('content')
    @php
        $metrics = $data['metrics'];
        $total = $data['meta']['total'];
        $kmProf = $metrics['profiles']['kmeans'];
        $maxRain = max(array_column($kmProf, 'rainfall')) ?: 1;
        $maxElev = max(array_column($kmProf, 'elevation')) ?: 1;
        $maxSlope = max(array_column($kmProf, 'slope')) ?: 1;
        $maxDist = max(array_column($kmProf, 'distance')) ?: 1;
    @endphp

    <x-page-header
        meta="Evaluasi internal · n_init = {{ $data['meta']['n_init'] }} · Fuzzifier m = {{ number_format($data['meta']['fuzzifier_m'], 1, ',', '.') }}"
        title="Perbandingan K-Means dan Fuzzy C-Means"
        description="Evaluasi struktur klaster kedua algoritma pada {{ number_format($total, 0, ',', '.') }} titik sampel Kabupaten Tuban dalam ruang PCA(2) tanpa bobot AHP."
    >
        <a class="btn btn-secondary" href="{{ route('export') }}" download="kerawanan-banjir-tuban.csv">
            <x-icon name="download" />
            <span>Unduh hasil CSV</span>
        </a>
    </x-page-header>

    <div class="bezel-shell" data-reveal>
        <section class="bezel-core agreement-lead" aria-label="Ringkasan kesepakatan model">
        <div class="agreement-copy">
            <div class="agreement-figure" data-count="{{ number_format($metrics['agreement'], 2, '.', '') }}" data-decimals="2" data-suffix="%">
                {{ number_format($metrics['agreement'], 2, ',', '.') }}%
            </div>
            <h2>Kesepakatan spasial antar model</h2>
            <p>Dengan inisialisasi ganda (<span class="mono">n_init = 20</span>, <span class="mono">best_seed = {{ $data['meta']['fcm_best_seed'] }}</span>), hampir seluruh titik mendapat label kerawanan yang sama pada K-Means dan Fuzzy C-Means.</p>
        </div>

        <div class="agreement-split">
            <div class="split-bar" role="img" aria-label="{{ number_format($metrics['agreement_count'], 0, ',', '.') }} titik sepakat dan {{ $metrics['disagreement_count'] }} titik berbeda">
                <span class="split-agree bar-grow" style="width: {{ number_format(($metrics['agreement_count'] / $total) * 100, 4, '.', '') }}%"></span>
                <span class="split-disagree" style="width: {{ number_format(($metrics['disagreement_count'] / $total) * 100, 4, '.', '') }}%"></span>
            </div>
            <div class="split-numbers">
                <div>
                    <strong data-count="{{ $metrics['agreement_count'] }}" data-decimals="0">{{ number_format($metrics['agreement_count'], 0, ',', '.') }}</strong>
                    <span>Titik label sama</span>
                </div>
                <div>
                    <strong data-count="{{ $metrics['disagreement_count'] }}" data-decimals="0">{{ number_format($metrics['disagreement_count'], 0, ',', '.') }}</strong>
                    <span>Titik label berbeda</span>
                </div>
            </div>
            <div class="action-row">
                <a class="btn btn-primary" href="{{ route('map', ['method' => 'fcm', 'disagree' => 1]) }}">Lihat {{ $metrics['disagreement_count'] }} titik berbeda</a>
                <a class="btn btn-secondary" href="{{ route('dataset', ['disagree' => 1]) }}">Buka di tabel</a>
            </div>
        </div>
        </section>
    </div>

    <section class="comp-section" data-reveal style="--reveal-delay: 60ms" aria-labelledby="heading-matrix">
        <div class="section-bar">
            <h2 id="heading-matrix">Performa metrik pada k = 3</h2>
            <p>Garis merah menandai batas target DBI 0,80 (lebih rendah lebih baik).</p>
        </div>

        <div class="dist-compare-grid">
            @foreach ([
                'kmeans' => ['K-Means', 'Hard clustering (1 label tegas per titik)', 'n_init=20'],
                'fcm' => ['Fuzzy C-Means', 'Soft clustering (derajat keanggotaan m = 1,5)', 'seed=50'],
            ] as $key => [$title, $sub, $badgeText])
                @php
                    $dbi = $metrics[$key]['dbi'];
                    $sil = $metrics[$key]['silhouette'];
                @endphp
                <div class="dist-card">
                    <div class="dist-card-head">
                        <div>
                            <h3>{{ $title }}</h3>
                            <span>{{ $sub }}</span>
                        </div>
                        <span class="card-tag">{{ $badgeText }}</span>
                    </div>

                    <div class="gauge-stack">
                        <div>
                            <div class="gauge-head">
                                <span>Davies-Bouldin Index (DBI)</span>
                                <strong>{{ number_format($dbi, 4, ',', '.') }}</strong>
                            </div>
                            <div class="gauge-track">
                                <span class="gauge-fill bar-grow" style="width: {{ number_format(min(100, $dbi * 100), 2, '.', '') }}%"></span>
                                <span class="gauge-target" style="inset-inline-start: 80%" title="Target DBI 0,80"></span>
                            </div>
                            <div class="gauge-caption">Memenuhi target (&lt; 0,80)</div>
                        </div>

                        <div>
                            <div class="gauge-head">
                                <span>Silhouette Score</span>
                                <strong>{{ number_format($sil, 4, ',', '.') }}</strong>
                            </div>
                            <div class="gauge-track">
                                <span class="gauge-fill is-low bar-grow" style="width: {{ number_format(min(100, $sil * 100), 2, '.', '') }}%"></span>
                            </div>
                            <div class="gauge-caption">Semakin mendekati 1,00 semakin terpisah</div>
                        </div>
                    </div>

                    <div class="proportion-bar" role="img" aria-label="Proporsi klaster {{ $title }}">
                        @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                            <span class="seg-{{ strtolower($tier) }}" style="width: {{ number_format(($metrics[$key]['counts'][$tier] / $total) * 100, 4, '.', '') }}%"></span>
                        @endforeach
                    </div>
                    <div class="dist-legend">
                        @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                            <div>
                                <span class="prop-cell-label">
                                    <span class="risk-mark risk-mark-{{ strtolower($tier) }}" aria-hidden="true"></span>
                                    {{ $tier }}
                                </span>
                                <strong>{{ number_format($metrics[$key]['counts'][$tier], 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <x-k-benchmark :bench="$metrics['k_benchmark']" />

    <section class="comp-section" data-reveal aria-labelledby="heading-profiles">
        <div class="section-bar">
            <h2 id="heading-profiles">Profil rata-rata parameter fisik per klaster (K-Means)</h2>
            <p>Dihitung langsung dari {{ number_format($total, 0, ',', '.') }} titik valid beserta perbandingan relatif antar tier.</p>
        </div>

        <div class="matrix-scroll" tabindex="0" role="region" aria-labelledby="heading-profiles">
            <table class="editorial-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="num">Titik</th>
                        <th class="num">Curah hujan (mm)</th>
                        <th class="num">Elevasi (m)</th>
                        <th class="num">Lereng (&deg;)</th>
                        <th class="num">Jarak sungai (m)</th>
                        <th class="num">Skor lahan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                        @php $prof = $kmProf[$tier]; @endphp
                        <tr>
                            <td><x-risk-badge :risk="$tier" /></td>
                            <td class="num">{{ number_format($prof['count'], 0, ',', '.') }}</td>
                            <td class="num"><div class="mini-bar-cell"><span>{{ number_format($prof['rainfall'], 1, ',', '.') }}</span><span class="mini-bar-track"><span style="width: {{ round(($prof['rainfall'] / $maxRain) * 100) }}%"></span></span></div></td>
                            <td class="num"><div class="mini-bar-cell"><span>{{ number_format($prof['elevation'], 1, ',', '.') }}</span><span class="mini-bar-track"><span style="width: {{ round(($prof['elevation'] / $maxElev) * 100) }}%"></span></span></div></td>
                            <td class="num"><div class="mini-bar-cell"><span>{{ number_format($prof['slope'], 2, ',', '.') }}</span><span class="mini-bar-track"><span style="width: {{ round(($prof['slope'] / $maxSlope) * 100) }}%"></span></span></div></td>
                            <td class="num"><div class="mini-bar-cell"><span>{{ number_format($prof['distance'], 1, ',', '.') }}</span><span class="mini-bar-track"><span style="width: {{ round(($prof['distance'] / $maxDist) * 100) }}%"></span></span></div></td>
                            <td class="num"><div class="mini-bar-cell"><span>{{ number_format($prof['landuse_score'], 2, ',', '.') }}</span><span class="mini-bar-track"><span style="width: {{ round(($prof['landuse_score'] / 5) * 100) }}%"></span></span></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="fcm-insights" data-reveal aria-label="Keunggulan soft clustering FCM dan panduan baca">
        <div class="insight-panel insight-panel-accent">
            <h2>Deteksi zona transisi oleh FCM</h2>
            <div class="fcm-kpi-pair">
                <div>
                    <strong>{{ number_format($metrics['fpc'], 4, ',', '.') }}</strong>
                    <span>Fuzzy Partition Coefficient</span>
                </div>
                <div>
                    <strong>{{ number_format($metrics['transitions'], 0, ',', '.') }}</strong>
                    <span>Titik zona transisi ({{ number_format($metrics['transition_pct'], 2, ',', '.') }}%)</span>
                </div>
            </div>
            <p>Titik dengan derajat keanggotaan maksimum di bawah 85% ditandai sebagai zona transisi karena karakteristik fisiknya berada dekat perbatasan antar klaster.</p>
            <div class="action-row">
                <a class="btn btn-primary" href="{{ route('map', ['method' => 'fcm', 'transition' => 1]) }}">Tampilkan zona transisi di peta</a>
            </div>
        </div>

        <div class="insight-panel">
            <h2>Cara membaca angka evaluasi</h2>
            <p>DBI dan Silhouette mengukur keterpisahan serta kekompakan klaster tanpa label kejadian banjir lapangan. Kesepakatan {{ number_format($metrics['agreement'], 2, ',', '.') }}% menunjukkan konsistensi antar algoritma, bukan akurasi prediksi banjir.</p>
            <p>Pada model Tuban <span class="mono">fcm_ninit20</span>, pemetaan label Tinggi, Sedang, dan Rendah memakai skor komposit lima parameter fisik ternormalisasi: hujan tinggi, elevasi rendah, lereng landai, dekat sungai, dan skor limpasan lahan tinggi.</p>
            <a class="btn-link" href="{{ route('methodology') }}">Baca rincian alur metodologi <x-icon name="arrow-right" /></a>
        </div>
    </section>
@endsection
