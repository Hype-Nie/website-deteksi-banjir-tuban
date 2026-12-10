import { formatNumber } from './format';

export function initBenchmark() {
    const widget = document.querySelector('#k-benchmark-widget');
    const dataEl = document.querySelector('#k-benchmark-data');
    if (!widget || !dataEl) return;

    const rows = JSON.parse(dataEl.textContent);
    const byK = new Map(rows.map((r) => [String(r.k), r]));
    const guide = widget.querySelector('#k-active-guide');
    const readout = widget.querySelector('#k-readout');
    const hits = [...widget.querySelectorAll('[data-k-point]')];
    const tableRows = [...widget.querySelectorAll('tr[data-k]')];

    function setActive(kValue) {
        const key = String(kValue);
        const row = byK.get(key);
        if (!row) return;

        hits.forEach((g) => {
            const match = g.dataset.kPoint === key;
            g.classList.toggle('is-selected', match);
            if (match && guide) {
                guide.setAttribute('x1', g.dataset.x);
                guide.setAttribute('x2', g.dataset.x);
            }
        });

        tableRows.forEach((tr) => {
            tr.classList.toggle('is-hover-k', tr.dataset.k === key);
        });

        if (readout) {
            const label = row.k === 3 ? 'k = 3 (aktif)' : `k = ${row.k}`;
            readout.querySelector('[data-r="k"]').textContent = label;
            readout.querySelector('[data-r="km_dbi"]').textContent = formatNumber(row.km_dbi, 4);
            readout.querySelector('[data-r="fcm_dbi"]').textContent = formatNumber(row.fcm_dbi, 4);
            readout.querySelector('[data-r="km_sil"]').textContent = formatNumber(row.km_sil, 4);
        }
    }

    hits.forEach((g) => {
        const k = g.dataset.kPoint;
        g.addEventListener('pointerenter', () => setActive(k));
        g.addEventListener('click', () => setActive(k));
        g.addEventListener('focus', () => setActive(k));
        g.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setActive(k);
            }
        });
    });

    tableRows.forEach((tr) => {
        const k = tr.dataset.k;
        tr.addEventListener('pointerenter', () => setActive(k));
        tr.addEventListener('click', () => setActive(k));
    });
}
