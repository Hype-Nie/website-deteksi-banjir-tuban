@extends('layouts.app')
@section('title', 'Data sampel')
@section('content')
    @php
        $chips = [];
        if (($filters['q'] ?? '') !== '') $chips[] = ['key' => 'q', 'label' => 'Cari: '.$filters['q']];
        if (($filters['method'] ?? 'kmeans') === 'fcm') $chips[] = ['key' => 'method', 'label' => 'Metode: FCM'];
        if (($filters['risk'] ?? '') !== '') $chips[] = ['key' => 'risk', 'label' => 'Kerawanan: '.$filters['risk']];
        if (($filters['landuse'] ?? '') !== '') $chips[] = ['key' => 'landuse', 'label' => 'Lahan: '.$filters['landuse']];
        if (! empty($filters['transition'])) $chips[] = ['key' => 'transition', 'label' => 'Zona transisi'];
        if (! empty($filters['disagree'])) $chips[] = ['key' => 'disagree', 'label' => 'Beda model'];
    @endphp

    <x-page-header
        meta="Dataset sumber: dataset_banjir_tuban_final.csv"
        title="Arsip titik sampel Tuban"
        description="Telusuri lima parameter fisik, klasifikasi K-Means dan FCM, serta derajat keanggotaan setiap titik grid. Ekspor CSV mengikuti filter aktif."
    >
        <a class="btn btn-primary" href="{{ route('export', request()->except('page')) }}" download="kerawanan-banjir-tuban.csv">
            <x-icon name="download" />
            <span>Unduh hasil filter</span>
        </a>
    </x-page-header>

    <div class="summary-band" data-reveal aria-label="Ringkasan pembersihan dataset">
        <div class="summary-kpi">
            <strong>{{ number_format($data['meta']['raw_total'], 0, ',', '.') }}</strong>
            <span>Total baris sumber</span>
        </div>
        <div class="summary-kpi">
            <strong>{{ number_format($data['meta']['total'], 0, ',', '.') }}</strong>
            <span>Titik sampel valid</span>
        </div>
        <div class="summary-kpi">
            <strong>{{ number_format($data['meta']['excluded'], 0, ',', '.') }}</strong>
            <span>Baris REMARK kosong</span>
        </div>
        <div class="summary-kpi">
            <strong>{{ number_format($points->total(), 0, ',', '.') }}</strong>
            <span>Cocok filter aktif</span>
        </div>
    </div>

    <form class="filter-ledger" data-reveal style="--reveal-delay: 50ms" method="get" action="{{ route('dataset') }}" aria-label="Filter data sampel">
        <div class="filter-group">
            <label for="filter-q">Cari ID atau penggunaan lahan</label>
            <input id="filter-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: 12349 atau Sawah">
        </div>

        <div class="filter-group">
            <label for="filter-method">Metode filter kategori</label>
            <select id="filter-method" name="method">
                <option value="kmeans" @selected(($filters['method'] ?? 'kmeans') === 'kmeans')>K-Means</option>
                <option value="fcm" @selected(($filters['method'] ?? '') === 'fcm')>Fuzzy C-Means</option>
            </select>
        </div>

        <div class="filter-group">
            <label for="filter-risk">Tingkat kerawanan</label>
            <select id="filter-risk" name="risk">
                <option value="">Semua tingkat</option>
                @foreach (['Tinggi', 'Sedang', 'Rendah'] as $tier)
                    <option value="{{ $tier }}" @selected(($filters['risk'] ?? '') === $tier)>{{ $tier }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <label for="filter-landuse">Penggunaan lahan</label>
            <select id="filter-landuse" name="landuse">
                <option value="">Semua penggunaan lahan</option>
                @foreach ($data['meta']['landuses'] as $landuse)
                    <option value="{{ $landuse }}" @selected(($filters['landuse'] ?? '') === $landuse)>{{ $landuse }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-flags">
            <div class="flag-checks">
                <label class="inline-check">
                    <input type="checkbox" name="transition" value="1" @checked(!empty($filters['transition']))>
                    <span>Zona transisi FCM (&lt; 85%)</span>
                </label>
                <label class="inline-check">
                    <input type="checkbox" name="disagree" value="1" @checked(!empty($filters['disagree']))>
                    <span>Hanya titik beda model ({{ $data['metrics']['disagreement_count'] }})</span>
                </label>
            </div>
            <div class="filter-buttons">
                <button class="btn btn-primary" type="submit">Terapkan filter</button>
                <a class="btn btn-secondary" href="{{ route('dataset') }}">Reset</a>
            </div>
        </div>
    </form>

    @if (count($chips) > 0)
        <div class="active-chips" aria-label="Filter yang sedang aktif">
            @foreach ($chips as $chip)
                <a class="filter-chip" href="{{ route('dataset', request()->except([$chip['key'], 'page'])) }}" aria-label="Hapus filter {{ $chip['label'] }}">
                    <span>{{ $chip['label'] }}</span>
                    <x-icon name="close" />
                </a>
            @endforeach
        </div>
    @endif

    <section class="table-shell" data-reveal style="--reveal-delay: 80ms" aria-label="Tabel titik sampel">
        <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="dataset-table-caption">
            <table class="dataset-table">
                <caption id="dataset-table-caption">
                    Menampilkan {{ $points->total() ? number_format($points->firstItem(), 0, ',', '.') : 0 }} sampai {{ number_format($points->lastItem() ?? 0, 0, ',', '.') }} dari {{ number_format($points->total(), 0, ',', '.') }} titik sampel valid.
                </caption>
                <thead>
                    <tr>
                        <th scope="col">ID titik</th>
                        <th scope="col">Penggunaan lahan</th>
                        <th scope="col" class="num">Hujan <small>mm</small></th>
                        <th scope="col" class="num">Elevasi <small>m</small></th>
                        <th scope="col" class="num">Lereng <small>&deg;</small></th>
                        <th scope="col" class="num">Jarak sungai <small>m</small></th>
                        <th scope="col">K-Means</th>
                        <th scope="col">FCM</th>
                        <th scope="col">Kepastian FCM</th>
                        <th scope="col">Peta</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($points as $point)
                        <tr>
                            <th scope="row">#{{ $point['id'] }}</th>
                            <td data-label="Penggunaan lahan" class="cell-landuse">{{ $point['landuse'] }}</td>
                            <td data-label="Hujan (mm)" class="num">{{ number_format($point['rainfall'], 1, ',', '.') }}</td>
                            <td data-label="Elevasi (m)" class="num">{{ number_format($point['elevation'], 1, ',', '.') }}</td>
                            <td data-label="Lereng (deg)" class="num">{{ number_format($point['slope'], 1, ',', '.') }}</td>
                            <td data-label="Jarak sungai (m)" class="num">{{ number_format($point['distance'], 1, ',', '.') }}</td>
                            <td data-label="K-Means"><x-risk-badge :risk="$point['kmeans']" /></td>
                            <td data-label="FCM"><x-risk-badge :risk="$point['fcm']" /></td>
                            <td data-label="Kepastian FCM">
                                <div class="cell-status">
                                    <span class="mono">{{ number_format($point['certainty'], 1, ',', '.') }}%</span>
                                    @if ($point['transition'])
                                        <span class="transition-tag">Transisi</span>
                                    @endif
                                    @if ($point['disagree'])
                                        <span class="disagree-note">Beda model</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Lokasi">
                                <a class="btn-icon" href="{{ route('map', ['titik' => $point['id']]) }}" aria-label="Lihat titik {{ $point['id'] }} pada peta" title="Lihat pada peta">
                                    <x-icon name="pin" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty-cell">
                                <div class="empty-ledger">
                                    <h2>Tidak ada titik yang cocok</h2>
                                    <p>Tidak ditemukan sampel yang memenuhi kombinasi pencarian atau filter saat ini. Ubah kata kunci atau kembalikan semua filter.</p>
                                    <a href="{{ route('dataset') }}" class="btn btn-secondary">Reset semua filter</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-bar">
            <span>Halaman <strong class="mono">{{ $points->currentPage() }}</strong> dari <strong class="mono">{{ $points->lastPage() }}</strong> ({{ number_format($points->total(), 0, ',', '.') }} titik)</span>
            <nav class="pagination-nav" aria-label="Navigasi halaman data sampel">
                <a class="btn btn-secondary {{ $points->onFirstPage() ? 'is-disabled' : '' }}" @if (! $points->onFirstPage()) href="{{ $points->previousPageUrl() }}" @else aria-disabled="true" tabindex="-1" @endif>
                    <x-icon name="chev-left" />
                    <span>Sebelumnya</span>
                </a>
                <span class="pagination-page">{{ $points->currentPage() }} / {{ $points->lastPage() }}</span>
                <a class="btn btn-secondary {{ ! $points->hasMorePages() ? 'is-disabled' : '' }}" @if ($points->hasMorePages()) href="{{ $points->nextPageUrl() }}" @else aria-disabled="true" tabindex="-1" @endif>
                    <span>Berikutnya</span>
                    <x-icon name="chev-right" />
                </a>
            </nav>
        </div>
    </section>
@endsection
