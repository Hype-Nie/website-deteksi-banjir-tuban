@extends('layouts.app')
@section('title', 'Analisis titik')
@section('content')
    @php
        $ranges = $data['meta']['ranges'];
        $sampleSedang = collect($data['points'])->first(fn ($p) => $p['kmeans'] === 'Sedang' && ! $p['transition']);
        $sampleRendah = collect($data['points'])->first(fn ($p) => $p['kmeans'] === 'Rendah' && ! $p['transition']);
        $sampleTrans = collect($data['points'])->first(fn ($p) => $p['transition'] && $p['certainty'] < 65);
        $presets = [
            'notebook' => $data['meta']['example'],
        ];
        if ($sampleSedang) {
            $presets['sedang'] = [
                'rainfall' => round($sampleSedang['rainfall'], 1), 'elevation' => round($sampleSedang['elevation'], 1),
                'slope' => round($sampleSedang['slope'], 1), 'distance' => round($sampleSedang['distance'], 1),
                'landuse' => $sampleSedang['landuse'],
            ];
        }
        if ($sampleRendah) {
            $presets['rendah'] = [
                'rainfall' => round($sampleRendah['rainfall'], 1), 'elevation' => round($sampleRendah['elevation'], 1),
                'slope' => round($sampleRendah['slope'], 1), 'distance' => round($sampleRendah['distance'], 1),
                'landuse' => $sampleRendah['landuse'],
            ];
        }
        if ($sampleTrans) {
            $presets['transisi'] = [
                'rainfall' => round($sampleTrans['rainfall'], 1), 'elevation' => round($sampleTrans['elevation'], 1),
                'slope' => round($sampleTrans['slope'], 1), 'distance' => round($sampleTrans['distance'], 1),
                'landuse' => $sampleTrans['landuse'],
            ];
        }
        $fields = [
            ['rainfall', 'Curah hujan', 'mm', 0, 15000, '2000', $ranges['rainfall'], 'Masukkan angka antara 0 dan 15.000 mm.'],
            ['elevation', 'Elevasi lahan', 'm', -500, 9000, '12', $ranges['elevation'], 'Masukkan angka antara -500 dan 9.000 m.'],
            ['slope', 'Kemiringan lereng', 'deg', 0, 90, '2.0', $ranges['slope'], 'Masukkan sudut antara 0 dan 90 derajat.'],
            ['distance', 'Jarak dari sungai', 'm', 0, 1000000, '50', $ranges['distance'], 'Masukkan jarak antara 0 dan 1.000.000 m.'],
        ];
    @endphp

    <x-page-header
        meta="Inferensi langsung · Bundle fcm_ninit20 (PCA 2 komponen)"
        title="Simulasi analisis titik baru"
        description="Masukkan lima parameter fisik atau pilih contoh titik nyata Kabupaten Tuban untuk menjalankan inferensi K-Means dan Fuzzy C-Means."
    />

    <div class="worksheet-grid">
        <section class="worksheet-panel" data-reveal aria-labelledby="worksheet-title">
            <div class="worksheet-head">
                <h2 id="worksheet-title">Parameter fisik wilayah</h2>
                <p>Rentang di atas setiap kolom menunjukkan nilai minimum hingga maksimum pada data latih Tuban.</p>
            </div>

            <div class="preset-row" role="group" aria-label="Contoh parameter cepat">
                <span class="preset-label">Isi cepat:</span>
                <button class="preset-btn" type="button" id="example-input" data-preset="notebook">
                    <span class="risk-mark risk-mark-tinggi" aria-hidden="true"></span>Contoh notebook
                </button>
                @if ($sampleSedang)
                    <button class="preset-btn" type="button" data-preset="sedang">
                        <span class="risk-mark risk-mark-sedang" aria-hidden="true"></span>Titik #{{ $sampleSedang['id'] }}
                    </button>
                @endif
                @if ($sampleRendah)
                    <button class="preset-btn" type="button" data-preset="rendah">
                        <span class="risk-mark risk-mark-rendah" aria-hidden="true"></span>Titik #{{ $sampleRendah['id'] }}
                    </button>
                @endif
                @if ($sampleTrans)
                    <button class="preset-btn" type="button" data-preset="transisi">Transisi #{{ $sampleTrans['id'] }}</button>
                @endif
            </div>

            <form id="prediction-form" action="{{ route('predict') }}" method="post" novalidate>
                @csrf
                <div class="param-grid">
                    @foreach ($fields as [$name, $label, $unit, $min, $max, $placeholder, $range, $errText])
                        <div class="param-field">
                            <label for="input-{{ $name }}">{{ $label }}</label>
                            <span id="hint-{{ $name }}" class="field-hint">
                                Rentang Tuban: {{ number_format($range['min'], 1, ',', '.') }} s/d {{ number_format($range['max'], 1, ',', '.') }} {{ $unit }}
                            </span>
                            <div class="unit-wrap">
                                <input
                                    id="input-{{ $name }}"
                                    name="{{ $name }}"
                                    type="number"
                                    inputmode="decimal"
                                    step="any"
                                    min="{{ $min }}"
                                    max="{{ $max }}"
                                    placeholder="{{ $placeholder }}"
                                    aria-describedby="hint-{{ $name }}"
                                    data-error="error-{{ $name }}"
                                    required
                                >
                                <span class="unit-suffix" aria-hidden="true">{{ $unit === 'deg' ? '°' : $unit }}</span>
                            </div>
                            <div id="error-{{ $name }}" class="field-error">
                                <x-icon name="alert" label="Galat" />
                                <span>{{ $errText }}</span>
                            </div>
                        </div>
                    @endforeach

                    <div class="param-field is-full">
                        <label for="input-landuse">Penggunaan lahan (REMARK)</label>
                        <span id="hint-landuse" class="field-hint">Dipetakan otomatis ke skor limpasan 1 sampai 5 sesuai notebook.</span>
                        <select id="input-landuse" name="landuse" aria-describedby="hint-landuse" data-error="error-landuse" required>
                            <option value="">Pilih jenis penggunaan lahan</option>
                            @foreach ($data['meta']['landuse_summary'] as $item)
                                <option value="{{ $item['name'] }}">{{ $item['name'] }} (skor {{ $item['score'] }})</option>
                            @endforeach
                        </select>
                        <div id="error-landuse" class="field-error">
                            <x-icon name="alert" label="Galat" />
                            <span>Pilih salah satu kategori penggunaan lahan Kabupaten Tuban.</span>
                        </div>
                    </div>
                </div>

                <div class="range-warning" id="range-warning" role="status" hidden></div>
                <div class="form-alert" id="prediction-error" role="alert" hidden></div>

                <div class="worksheet-actions">
                    <button class="btn btn-primary" type="submit" id="predict-submit">Jalankan analisis</button>
                    <button class="btn btn-secondary" type="reset" id="reset-form">Bersihkan kolom</button>
                </div>
            </form>
        </section>

        <section class="result-panel" data-reveal style="--reveal-delay: 80ms" id="prediction-output" aria-live="polite" aria-atomic="true">
            <div class="result-empty">
                <p class="result-empty-kicker">Menunggu input parameter</p>
                <h2>Hasil analisis belum dibuat</h2>
                <p>Lengkapi kelima kolom di samping atau pilih salah satu tombol <strong>Isi cepat</strong>, lalu tekan <strong>Jalankan analisis</strong>.</p>
            </div>
        </section>
    </div>

    <div class="advisory-strip worksheet-note" data-reveal style="--reveal-delay: 120ms">
        <x-icon name="info" />
        <div>
            <strong>Catatan batas ekstrapolasi model.</strong>
            <p>QuantileTransformer memetakan nilai di luar rentang data latih ke ujung distribusi. Derajat keanggotaan FCM mengukur kedekatan ke pusat klaster pada ruang PCA(2), bukan peluang kejadian banjir.</p>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $predictionConfig = [
            'example' => $data['meta']['example'],
            'presets' => $presets,
            'ranges' => $data['meta']['ranges'],
        ];
    @endphp
    <script type="application/json" id="prediction-config">@json($predictionConfig)</script>
@endpush
