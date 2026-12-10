import {
    escapeHtml,
    formatNumber,
    membershipBars,
    riskBadge,
    sanitizeCsvText,
} from './format';
import { showToast } from '../ui/motion';

export function downloadFilteredCsv(rows) {
    const headers = [
        'id', 'penggunaan_lahan', 'skor_lahan', 'curah_hujan', 'elevasi',
        'lereng', 'jarak_sungai', 'X', 'Y', 'latitude', 'longitude',
        'kmeans', 'fcm', 'sepakat_model', 'keanggotaan_tinggi',
        'keanggotaan_sedang', 'keanggotaan_rendah', 'kepastian_fcm', 'zona_transisi',
    ];
    const lines = [headers];
    for (const p of rows) {
        lines.push([
            p.id, sanitizeCsvText(p.landuse), p.landuse_score, p.rainfall, p.elevation,
            p.slope, p.distance, p.x, p.y, p.lat, p.lng,
            p.kmeans, p.fcm, p.disagree ? 'Tidak' : 'Ya',
            p.membership.Tinggi, p.membership.Sedang, p.membership.Rendah,
            p.certainty, p.transition ? 'Ya' : 'Tidak',
        ]);
    }
    const csv = '\uFEFF' + lines
        .map((row) => row.map((cell) => `"${String(cell).replaceAll('"', '""')}"`).join(','))
        .join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'kerawanan-banjir-tuban.csv';
    link.click();
    URL.revokeObjectURL(url);
}

export function renderDossier(panel, point, { datasetUrl, onClear }) {
    if (!point) {
        panel.classList.remove('has-point');
        panel.setAttribute('aria-hidden', 'true');
        return;
    }

    panel.classList.add('has-point');
    panel.removeAttribute('aria-hidden');

    const tags = [];
    if (point.transition) tags.push('<span class="transition-tag">Zona transisi FCM (&lt; 85%)</span>');
    if (point.disagree) tags.push('<span class="transition-tag">Label beda antar model</span>');

    const coordText = `${point.lat.toFixed(5)}, ${point.lng.toFixed(5)}`;
    const tableHref = datasetUrl ? `${datasetUrl}?q=${encodeURIComponent(String(point.id))}` : '';

    panel.innerHTML = `
        <div class="animate-in">
            <div class="dossier-head">
                <div>
                    <div class="dossier-kicker">Rincian koordinat</div>
                    <h2 class="dossier-id">Titik #${escapeHtml(point.id)}</h2>
                    <p class="dossier-landuse">${escapeHtml(point.landuse)} (skor ${escapeHtml(point.landuse_score)})</p>
                </div>
                <button type="button" class="btn-icon" id="clear-point" aria-label="Tutup rincian titik" title="Tutup (Esc)">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>
            <div class="dossier-models">
                <div>
                    <span class="dossier-model-label">K-Means</span>
                    ${riskBadge(point.kmeans)}
                </div>
                <div>
                    <span class="dossier-model-label">Fuzzy C-Means</span>
                    ${riskBadge(point.fcm)}
                </div>
            </div>
            <dl class="dossier-params">
                <div><dt>Curah hujan</dt><dd>${formatNumber(point.rainfall, 1)} mm</dd></div>
                <div><dt>Elevasi</dt><dd>${formatNumber(point.elevation, 1)} m</dd></div>
                <div><dt>Lereng</dt><dd>${formatNumber(point.slope, 1)}&deg;</dd></div>
                <div><dt>Jarak sungai</dt><dd>${formatNumber(point.distance, 1)} m</dd></div>
            </dl>
            <div class="sheet-head">
                <span>Derajat keanggotaan FCM</span>
                <span class="sheet-method-label">${formatNumber(point.certainty, 2)}%</span>
            </div>
            ${membershipBars(point)}
            ${tags.length ? `<div class="dossier-tags">${tags.join('')}</div>` : ''}
            <div class="dossier-coords-box">
                <span>WGS 84: ${coordText}</span>
                <span>UTM 50S: ${formatNumber(point.x, 1)}, ${formatNumber(point.y, 1)}</span>
            </div>
            <div class="dossier-actions">
                <button type="button" class="btn btn-secondary btn-compact" id="copy-coords">Salin koordinat</button>
                ${tableHref ? `<a class="btn btn-secondary btn-compact" href="${tableHref}">Lihat di tabel</a>` : ''}
            </div>
        </div>
    `;

    panel.querySelector('#clear-point')?.addEventListener('click', onClear);
    panel.querySelector('#copy-coords')?.addEventListener('click', async (event) => {
        const btn = event.currentTarget;
        try {
            await navigator.clipboard.writeText(coordText);
            btn.textContent = 'Tersalin';
            showToast(`Koordinat Titik #${point.id} disalin (${coordText})`);
            setTimeout(() => { btn.textContent = 'Salin koordinat'; }, 1600);
        } catch {
            showToast(`Koordinat: ${coordText}`);
        }
    });
}
