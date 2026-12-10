@extends('layouts.app')
@section('title', 'Metodologi')
@section('content')
    @php
        $meta = $data['meta'];
        $pca = $data['metrics']['pca'];
        $stages = $data['metrics']['stages'];
    @endphp

    <x-page-header
        meta="Dokumentasi teknis · Model aktif: {{ $meta['model_id'] }}"
        title="Alur pengolahan dan dasar model"
        description="Rincian pembersihan data, transformasi non-AHP berbasis PCA(2), pelatihan K-Means dan FCM multi-inisialisasi, serta batas interpretasi hasil."
    />

    <div class="method-top-grid">
        <article class="method-prose" data-reveal>
            <h2>Ringkasan pendekatan</h2>
            <p>Analisis kerawanan banjir Kabupaten Tuban ini membandingkan klasterisasi tegas (K-Means) dan klasterisasi lunak (Fuzzy C-Means) pada lima parameter fisik: curah hujan, elevasi, kemiringan lereng, jarak ke sungai, dan penggunaan lahan. Seluruh transformasi fitur pada model aktif bekerja berbasis data tanpa pembobotan subjektif AHP.</p>
            <p>Aplikasi memuat dua bundle model terlatih (<span class="mono">model_kmeans_tuban_4_fcm_ninit20.pkl</span> dan <span class="mono">model_fcm_tuban_4_fcm_ninit20.pkl</span>) tanpa melatih ulang. Perintah persiapan memverifikasi bahwa seluruh {{ number_format($meta['total'], 0, ',', '.') }} label inferensi K-Means cocok persis dengan label pelatihan tersimpan.</p>

            <ol class="step-ledger">
                <li>
                    <div>
                        <strong>Pembersihan data spasial</strong>
                        <p>Dari {{ number_format($meta['raw_total'], 0, ',', '.') }} baris grid sumber, {{ number_format($meta['excluded'], 0, ',', '.') }} baris tanpa nilai penggunaan lahan (<span class="mono">REMARK</span>) dikecualikan secara eksplisit sehingga tersisa {{ number_format($meta['total'], 0, ',', '.') }} titik valid.</p>
                    </div>
                </li>
                <li>
                    <div>
                        <strong>Skoring penggunaan lahan</strong>
                        <p>Tujuh kategori <span class="mono">REMARK</span> dipetakan ke skor limpasan ordinal 1 hingga 5. Setiap kategori di luar tabel skoring ditolak agar tidak terjadi asumsi tersembunyi.</p>
                    </div>
                </li>
                <li>
                    <div>
                        <strong>Transformasi Quantile, Min-Max, dan PCA(2)</strong>
                        <p>Data fisik yang menceng kanan dinormalkan memakai <span class="mono">QuantileTransformer(normal)</span>, diskalakan ke rentang <span class="mono">[0, 1]</span> dengan <span class="mono">MinMaxScaler</span>, lalu direduksi menjadi dua komponen utama (<span class="mono">PCA(2)</span>) yang mempertahankan {{ number_format($pca['total_pct'], 2, ',', '.') }}% variansi.</p>
                    </div>
                </li>
                <li>
                    <div>
                        <strong>Klasterisasi K-Means dan FCM (n_init = {{ $meta['n_init'] }})</strong>
                        <p>K-Means memilih pusat terdekat untuk <span class="mono">k = 3</span>. FCM dijalankan {{ $meta['n_init'] }} kali dengan <span class="mono">m = {{ number_format($meta['fuzzifier_m'], 1, ',', '.') }}</span> untuk menghindari minimum lokal; partisi terbaik diperoleh pada <span class="mono">seed = {{ $meta['fcm_best_seed'] }}</span> dengan fungsi objektif terkecil.</p>
                    </div>
                </li>
                <li>
                    <div>
                        <strong>Pemetaan label dan proyeksi WGS 84</strong>
                        <p>Klaster diurutkan memakai skor kerawanan komposit dari lima parameter fisik ternormalisasi. Koordinat sumber <span class="mono">{{ $meta['crs'] }}</span> (UTM Zona 50S; nilai easting negatif karena Tuban berada di barat meridian pusat 117&deg; BT) diproyeksikan ke <span class="mono">{{ $meta['target_crs'] }}</span> (WGS 84).</p>
                    </div>
                </li>
            </ol>
        </article>

        <aside class="method-aside" data-reveal style="--reveal-delay: 80ms" aria-label="Spesifikasi model aktif">
            <section class="spec-box">
                <h3>Spesifikasi bundle aktif</h3>
                <dl class="spec-list">
                    <div><dt>Identitas model</dt><dd>{{ $meta['model_id'] }}</dd></div>
                    <div><dt>Jumlah klaster</dt><dd>3 (Tinggi, Sedang, Rendah)</dd></div>
                    <div><dt>Inisialisasi</dt><dd>n_init = {{ $meta['n_init'] }}</dd></div>
                    <div><dt>Fuzzifier FCM</dt><dd>m = {{ number_format($meta['fuzzifier_m'], 1, ',', '.') }}</dd></div>
                    <div><dt>Seed terbaik FCM</dt><dd>{{ $meta['fcm_best_seed'] }}</dd></div>
                    <div><dt>Ambang transisi</dt><dd>&lt; {{ number_format($meta['transition_threshold'], 0, ',', '.') }}%</dd></div>
                    <div><dt>CRS sumber</dt><dd>{{ $meta['crs'] }}</dd></div>
                    <div><dt>CRS tampilan</dt><dd>{{ $meta['target_crs'] }}</dd></div>
                </dl>
            </section>

            <section class="spec-box">
                <h3>Variansi terjelaskan PCA(2)</h3>
                <div class="pca-bar-group">
                    <div>
                        <div class="membership-row-head">
                            <span>Komponen Utama 1 (PC1)</span>
                            <strong class="mono">{{ number_format($pca['pc1_pct'], 2, ',', '.') }}%</strong>
                        </div>
                        <div class="pca-bar-track"><span class="is-accent bar-grow" style="width: {{ $pca['pc1_pct'] }}%"></span></div>
                    </div>
                    <div>
                        <div class="membership-row-head">
                            <span>Komponen Utama 2 (PC2)</span>
                            <strong class="mono">{{ number_format($pca['pc2_pct'], 2, ',', '.') }}%</strong>
                        </div>
                        <div class="pca-bar-track"><span class="bar-grow" style="width: {{ $pca['pc2_pct'] }}%"></span></div>
                    </div>
                    <div>
                        <div class="membership-row-head">
                            <span>Total (PC1 + PC2)</span>
                            <strong class="mono">{{ number_format($pca['total_pct'], 2, ',', '.') }}%</strong>
                        </div>
                        <div class="pca-bar-track"><span class="is-accent bar-grow" style="width: {{ $pca['total_pct'] }}%"></span></div>
                    </div>
                </div>
                <p style="font-size: 0.78rem; margin-bottom: 0;">Dibaca langsung dari objek <span class="mono">pca_model</span> di dalam file <span class="mono">.pkl</span>.</p>
            </section>
        </aside>
    </div>

    <div class="method-two-col" data-reveal>
        <section aria-labelledby="heading-loadings">
            <div class="section-bar">
                <h2 id="heading-loadings">Kontribusi (loading) fitur PCA</h2>
            </div>
            <div class="matrix-scroll" tabindex="0" role="region" aria-labelledby="heading-loadings">
                <table class="editorial-table">
                    <thead>
                        <tr>
                            <th>Parameter fisik</th>
                            <th class="num">PC1</th>
                            <th>Arah PC1</th>
                            <th class="num">PC2</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pca['loadings'] as $row)
                            @php
                                $mag = min(50, abs($row['pc1']) * 50);
                                $isNeg = $row['pc1'] < 0;
                                $left = $isNeg ? (50 - $mag) : 50;
                            @endphp
                            <tr>
                                <th>{{ $row['label'] }}</th>
                                <td class="num">{{ number_format($row['pc1'], 4, ',', '.') }}</td>
                                <td>
                                    <span class="diverge-track" aria-hidden="true">
                                        <span class="diverge-zero"></span>
                                        <span class="diverge-fill {{ $isNeg ? 'is-neg' : '' }}" style="inset-inline-start: {{ number_format($left, 2, '.', '') }}%; inline-size: {{ number_format($mag, 2, '.', '') }}%"></span>
                                    </span>
                                </td>
                                <td class="num">{{ number_format($row['pc2'], 4, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="heading-landuse">
            <div class="section-bar">
                <h2 id="heading-landuse">Skor limpasan penggunaan lahan</h2>
            </div>
            <div class="matrix-scroll" tabindex="0" role="region" aria-labelledby="heading-landuse">
                <table class="editorial-table">
                    <thead>
                        <tr>
                            <th>Kategori REMARK</th>
                            <th class="num">Skor (1-5)</th>
                            <th class="num">Jumlah titik</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($meta['landuse_summary'] as $row)
                            <tr>
                                <th>{{ $row['name'] }}</th>
                                <td class="num">
                                    <span class="score-pips" aria-hidden="true">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <span class="{{ $i <= $row['score'] ? 'is-on' : '' }}"></span>
                                        @endfor
                                    </span>{{ $row['score'] }}
                                </td>
                                <td class="num">{{ number_format($row['count'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div data-reveal>
        <x-experiment-stages :stages="$stages" />
    </div>

    <section class="limits-box" data-reveal aria-labelledby="heading-limits">
        <h2 id="heading-limits">Batas interpretasi</h2>
        <ul>
            <li>Model bersifat unsupervised clustering tanpa data kejadian banjir terverifikasi. Label kategori mencerminkan kemiripan karakter fisik, bukan validasi historis genangan.</li>
            <li>Peta menampilkan titik sampel grid sesuai dataset; sistem tidak menginterpolasi poligon kerawanan ataupun batas administrasi kecamatan.</li>
            <li>Dominasi <span class="mono">landuse_score</span> pada PC1 (loading 0,9862) mencerminkan variasi tinggi pada data tutupan lahan Tuban setelah transformasi Quantile + Min-Max.</li>
            <li>Tidak ada integrasi data cuaca waktu nyata. Derajat keanggotaan FCM dan FPC bukan probabilitas kejadian banjir.</li>
            <li>Sumber artefak berada di folder <span class="mono">model/</span>: <span class="mono">dataset_banjir_tuban_final.csv</span>, notebook <span class="mono">analisis_kerawanan_banjir_tuban_4_fcm_ninit20.ipynb</span>, dan dua bundle <span class="mono">.pkl</span>.</li>
        </ul>
    </section>
@endsection
