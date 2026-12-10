@props(['bench'])
@php
    $padL = 44; $padR = 20; $padT = 22; $padB = 34; $w = 480; $h = 228;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;
    $xFor = fn (int $idx): float => $padL + ($idx / (count($bench) - 1)) * $plotW;
    $yFor = fn (float $val): float => $padT + (1.0 - max(0.0, min(1.0, $val))) * $plotH;

    $kmSilPts = collect($bench)->values()->map(fn ($r, $i) => round($xFor($i), 1).','.round($yFor($r['km_sil']), 1))->implode(' ');
    $kmDbiPts = collect($bench)->values()->map(fn ($r, $i) => round($xFor($i), 1).','.round($yFor($r['km_dbi']), 1))->implode(' ');
    $fcmDbiPts = collect($bench)->values()->map(fn ($r, $i) => round($xFor($i), 1).','.round($yFor($r['fcm_dbi']), 1))->implode(' ');
    $targetY = round($yFor(0.8), 1);
    $k3X = round($xFor(1), 1);
    $defaultRow = $bench[1];
@endphp

<section class="comp-section" data-reveal id="k-benchmark-widget" aria-labelledby="heading-kbench">
    <div class="section-bar">
        <h2 id="heading-kbench">Bagaimana nilai DBI dan Silhouette berubah pada k = 2 sampai k = 6?</h2>
        <p>Arahkan kursor atau klik baris/titik untuk menyorot metrik tiap jumlah klaster.</p>
    </div>

    <div class="benchmark-split">
        <div class="chart-sheet">
            <div class="chart-readout" id="k-readout" aria-live="polite">
                <span>Dipilih: <strong data-r="k">k = {{ $defaultRow['k'] }} (aktif)</strong></span>
                <span>KM DBI <strong data-r="km_dbi">{{ number_format($defaultRow['km_dbi'], 4, ',', '.') }}</strong></span>
                <span>FCM DBI <strong data-r="fcm_dbi">{{ number_format($defaultRow['fcm_dbi'], 4, ',', '.') }}</strong></span>
                <span>KM Sil <strong data-r="km_sil">{{ number_format($defaultRow['km_sil'], 4, ',', '.') }}</strong></span>
            </div>

            <svg viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="Grafik interaktif Silhouette dan DBI untuk k sama dengan 2 sampai 6">
                @foreach ([0.2, 0.4, 0.6, 0.8, 1.0] as $tick)
                    @php $ty = round($yFor($tick), 1); @endphp
                    <line x1="{{ $padL }}" y1="{{ $ty }}" x2="{{ $w - $padR }}" y2="{{ $ty }}" stroke="var(--hairline)" stroke-width="1"/>
                    <text x="{{ $padL - 8 }}" y="{{ $ty + 4 }}" text-anchor="end" fill="var(--muted)" font-size="11" font-family="var(--font-mono)">{{ number_format($tick, 1, ',', '.') }}</text>
                @endforeach

                <line x1="{{ $padL }}" y1="{{ $targetY }}" x2="{{ $w - $padR }}" y2="{{ $targetY }}" stroke="var(--high)" stroke-width="1.3" stroke-dasharray="4 4"/>
                <text x="{{ $padL + 6 }}" y="{{ $targetY - 6 }}" text-anchor="start" fill="var(--high-text)" font-size="10" font-weight="600" font-family="var(--font-mono)">Batas DBI 0,80</text>

                <line id="k-active-guide" x1="{{ $k3X }}" y1="{{ $padT }}" x2="{{ $k3X }}" y2="{{ $h - $padB }}" stroke="var(--accent)" stroke-width="1.5" stroke-dasharray="3 3"/>

                <polyline class="chart-line-draw" style="--draw-delay: 80ms" fill="none" stroke="var(--low)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" points="{{ $kmSilPts }}"/>
                <polyline class="chart-line-draw" style="--draw-delay: 180ms" fill="none" stroke="var(--accent)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" points="{{ $kmDbiPts }}"/>
                <polyline fill="none" stroke="var(--medium-fill)" stroke-width="1.7" stroke-dasharray="4 3" points="{{ $fcmDbiPts }}"/>

                @foreach ($bench as $i => $row)
                    @php $cx = round($xFor($i), 1); @endphp
                    <g
                        class="chart-hit {{ $row['k'] === 3 ? 'is-selected' : '' }}"
                        data-k-point="{{ $row['k'] }}"
                        data-x="{{ $cx }}"
                        tabindex="0"
                        role="button"
                        aria-label="Pilih k sama dengan {{ $row['k'] }}"
                    >
                        <rect x="{{ $cx - 24 }}" y="{{ $padT }}" width="48" height="{{ $plotH + 22 }}" fill="transparent"/>
                        <circle class="chart-node" cx="{{ $cx }}" cy="{{ round($yFor($row['km_sil']), 1) }}" r="4.5" fill="var(--low)" stroke="var(--surface)" stroke-width="1.5"/>
                        <rect class="chart-node" x="{{ $cx - 4 }}" y="{{ round($yFor($row['km_dbi']), 1) - 4 }}" width="8" height="8" rx="1.5" fill="var(--accent)" stroke="var(--surface)" stroke-width="1.5"/>
                        <text x="{{ $cx }}" y="{{ $h - 11 }}" text-anchor="middle" fill="var(--ink)" font-size="11" font-weight="{{ $row['k'] === 3 ? '700' : '500' }}" font-family="var(--font-mono)">k={{ $row['k'] }}</text>
                    </g>
                @endforeach
            </svg>

            <div class="chart-legend">
                <span class="chart-key"><span class="key-line" style="background: var(--low)"></span>Silhouette K-Means</span>
                <span class="chart-key"><span class="key-line" style="background: var(--accent)"></span>DBI K-Means</span>
                <span class="chart-key"><span class="key-line key-dashed" style="border-color: var(--medium-fill)"></span>DBI FCM</span>
            </div>
        </div>

        <div class="matrix-scroll" tabindex="0" role="region" aria-label="Tabel benchmark k=2 sampai k=6">
            <table class="editorial-table">
                <thead>
                    <tr>
                        <th>k</th>
                        <th class="num">KM DBI</th>
                        <th class="num">FCM DBI</th>
                        <th class="num">KM Sil</th>
                        <th class="num">FCM Sil</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bench as $row)
                        <tr class="{{ $row['k'] === 3 ? 'is-active-row' : '' }}" data-k="{{ $row['k'] }}">
                            <th class="mono">k={{ $row['k'] }}</th>
                            <td class="num">{{ number_format($row['km_dbi'], 4, ',', '.') }}</td>
                            <td class="num">{{ number_format($row['fcm_dbi'], 4, ',', '.') }}</td>
                            <td class="num">{{ number_format($row['km_sil'], 4, ',', '.') }}</td>
                            <td class="num">{{ number_format($row['fcm_sil'], 4, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <script type="application/json" id="k-benchmark-data">@json($bench)</script>
</section>
