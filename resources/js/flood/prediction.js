import { escapeHtml, formatNumber, membershipBars, riskBadge } from './format';

const FIELD_LABELS = {
    rainfall: 'Curah hujan',
    elevation: 'Elevasi',
    slope: 'Kemiringan lereng',
    distance: 'Jarak sungai',
};

const EMPTY_MARKUP = `
    <div class="result-empty animate-in">
        <p class="result-empty-kicker">Menunggu input parameter</p>
        <h2>Hasil analisis belum dibuat</h2>
        <p>Lengkapi kelima kolom di samping atau pilih salah satu tombol <strong>Isi cepat</strong>, lalu tekan <strong>Jalankan analisis</strong>.</p>
    </div>
`;

export function initPrediction() {
    const form = document.querySelector('#prediction-form');
    const configEl = document.querySelector('#prediction-config');
    if (!form || !configEl) return;

    const config = JSON.parse(configEl.textContent);
    const submitBtn = document.querySelector('#predict-submit');
    const errorBox = document.querySelector('#prediction-error');
    const warningBox = document.querySelector('#range-warning');
    const output = document.querySelector('#prediction-output');

    function updateRangeAdvisory() {
        const outside = [];
        for (const [key, range] of Object.entries(config.ranges || {})) {
            const raw = form.elements[key]?.value;
            if (raw === '' || raw === undefined) continue;
            const num = Number(raw);
            if (!Number.isFinite(num)) continue;
            if (num < range.min || num > range.max) {
                outside.push(`${FIELD_LABELS[key]} (${formatNumber(num, 1)} di luar ${formatNumber(range.min, 1)} s/d ${formatNumber(range.max, 1)})`);
            }
        }
        if (outside.length) {
            warningBox.textContent = `Perhatian rentang latih: ${outside.join('; ')}. Analisis tetap dapat dijalankan, namun QuantileTransformer akan membatasi nilai pada tepi distribusi.`;
            warningBox.hidden = false;
        } else {
            warningBox.hidden = true;
            warningBox.textContent = '';
        }
    }

    function fillPreset(values) {
        if (!values) return;
        Object.entries(values).forEach(([key, value]) => {
            if (form.elements[key]) {
                form.elements[key].value = String(value);
                form.elements[key].dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        errorBox.hidden = true;
        updateRangeAdvisory();
    }

    form.addEventListener('input', updateRangeAdvisory);

    document.querySelectorAll('[data-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.preset;
            fillPreset(config.presets?.[key] ?? config.example);
        });
    });

    form.addEventListener('reset', () => {
        errorBox.hidden = true;
        errorBox.textContent = '';
        warningBox.hidden = true;
        warningBox.textContent = '';
        output.classList.remove('has-result');
        output.innerHTML = EMPTY_MARKUP;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        form.dispatchEvent(new CustomEvent('tuban:validate-form', { bubbles: true }));

        if (!form.checkValidity()) {
            const firstInvalid = form.querySelector(':invalid');
            firstInvalid?.focus();
            errorBox.textContent = 'Periksa kembali kolom yang ditandai sebelum menjalankan analisis.';
            errorBox.hidden = false;
            return;
        }

        submitBtn.disabled = true;
        submitBtn.classList.add('is-loading-bar');
        submitBtn.textContent = 'Memproses model...';
        errorBox.hidden = true;
        output.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: new FormData(form),
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const message = payload.errors
                    ? Object.values(payload.errors).flat().join(' ')
                    : response.status === 419
                        ? 'Sesi telah berakhir. Muat ulang halaman lalu ulangi analisis.'
                        : payload.message || 'Analisis belum dapat diproses. Silakan coba kembali.';
                throw new Error(message);
            }

            const point = payload.data;
            const certaintyClamped = Math.max(0, Math.min(100, Number(point.certainty)));
            const statusText = point.transition
                ? 'Zona transisi: keanggotaan maksimum di bawah ambang 85%. Karakteristik titik berada dekat perbatasan antar klaster.'
                : 'Stabil: keanggotaan maksimum mencapai atau melampaui ambang 85%, sehingga dominan pada satu klaster.';
            const diagHtml = point.pca && point.center_distances
                ? `
                    <div class="diag-grid" aria-label="Koordinat PCA dan jarak pusat FCM">
                        <div class="diag-cell">
                            <span>Proyeksi PC1 / PC2</span>
                            <strong>${formatNumber(point.pca.pc1, 4)} / ${formatNumber(point.pca.pc2, 4)}</strong>
                        </div>
                        <div class="diag-cell">
                            <span>Jarak pusat FCM (T / S / R)</span>
                            <strong>${formatNumber(point.center_distances.Tinggi, 3)} / ${formatNumber(point.center_distances.Sedang, 3)} / ${formatNumber(point.center_distances.Rendah, 3)}</strong>
                        </div>
                    </div>
                `
                : '';

            output.classList.add('has-result');
            output.innerHTML = `
                <div class="animate-in">
                    <div class="worksheet-head">
                        <h2>Hasil analisis titik</h2>
                        <p>Inferensi dari bundle <span class="mono">fcm_ninit20</span> tanpa melatih ulang model.</p>
                    </div>
                    <div class="result-tiers">
                        <div class="result-tier-box">
                            <h3>K-Means (tegas)</h3>
                            ${riskBadge(point.kmeans)}
                            <p>Pusat Euclidean terdekat</p>
                        </div>
                        <div class="result-tier-box">
                            <h3>Fuzzy C-Means (lunak)</h3>
                            ${riskBadge(point.fcm)}
                            <p>Kepastian ${formatNumber(point.certainty, 2)}%</p>
                        </div>
                    </div>
                    <div class="threshold-meter">
                        <div class="membership-row-head">
                            <span>Posisi terhadap ambang transisi (85%)</span>
                            <strong class="mono">${formatNumber(point.certainty, 2)}%</strong>
                        </div>
                        <div class="threshold-track">
                            <span class="threshold-fill bar-grow ${point.transition ? 'is-transition' : ''}" style="width: ${certaintyClamped}%"></span>
                            <span class="threshold-gate" title="Ambang 85%"></span>
                        </div>
                        <p style="font-size: 0.75rem; margin: 0;">${escapeHtml(statusText)}</p>
                    </div>
                    <div class="sheet-head">
                        <span>Derajat keanggotaan FCM</span>
                        <span class="card-tag">${point.disagree ? 'Beda kategori' : 'Sepakat'}</span>
                    </div>
                    ${membershipBars(point)}
                    ${diagHtml}
                </div>
            `;

            output.querySelectorAll('.membership-track > span').forEach((bar) => {
                bar.classList.add('bar-grow');
            });
        } catch (err) {
            errorBox.textContent = err.message;
            errorBox.hidden = false;
        } finally {
            output.setAttribute('aria-busy', 'false');
            submitBtn.disabled = false;
            submitBtn.classList.remove('is-loading-bar');
            submitBtn.textContent = 'Jalankan analisis';
        }
    });
}
