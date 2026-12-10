@props(['stages'])
<section class="comp-section" aria-labelledby="heading-stages">
    <div class="section-bar">
        <h2 id="heading-stages">Evolusi eksperimen model (tahap 1 hingga 4)</h2>
        <p>Alasan pemilihan model <span class="mono">fcm_ninit20</span>: menghindari minimum lokal FCM inisialisasi tunggal.</p>
    </div>

    <div class="matrix-scroll" tabindex="0" role="region" aria-labelledby="heading-stages">
        <table class="editorial-table">
            <thead>
                <tr>
                    <th>Tahap</th>
                    <th>Konfigurasi</th>
                    <th class="num">KM DBI</th>
                    <th class="num">FCM DBI</th>
                    <th class="num">KM Sil</th>
                    <th class="num">FCM Sil</th>
                    <th class="num">FPC</th>
                    <th class="num">Sepakat</th>
                    <th class="num">Transisi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($stages as $stage)
                    <tr class="{{ $stage['active'] ? 'is-active-row' : '' }}">
                        <th>{{ $stage['name'] }}@if ($stage['active']) <span class="mono">(aktif)</span>@endif</th>
                        <td>{{ $stage['config'] }}</td>
                        <td class="num">{{ number_format($stage['km_dbi'], 4, ',', '.') }}</td>
                        <td class="num">{{ number_format($stage['fcm_dbi'], 4, ',', '.') }}</td>
                        <td class="num">{{ number_format($stage['km_sil'], 4, ',', '.') }}</td>
                        <td class="num">{{ number_format($stage['fcm_sil'], 4, ',', '.') }}</td>
                        <td class="num">{{ number_format($stage['fpc'], 4, ',', '.') }}</td>
                        <td class="num">{{ number_format($stage['agreement'], 2, ',', '.') }}%</td>
                        <td class="num">{{ number_format($stage['transitions'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
