import { escapeHtml, riskBadge } from './format';

const MAX_RESULTS = 8;

export function initMapSearch({ input, resultsEl, getPoints, getMethod, onPick }) {
    if (!input || !resultsEl) return { close: () => {}, isOpen: () => false };

    let currentHits = [];

    function close() {
        resultsEl.hidden = true;
        resultsEl.innerHTML = '';
        input.setAttribute('aria-expanded', 'false');
        currentHits = [];
    }

    function isOpen() {
        return !resultsEl.hidden;
    }

    function pick(point) {
        input.value = `#${point.id}`;
        close();
        onPick(point);
    }

    function render(query) {
        const clean = query.trim().toLowerCase().replace(/^#/, '');
        if (!clean) {
            close();
            return;
        }

        const points = getPoints();
        const method = getMethod();
        const exactPrefix = [];
        const partial = [];

        for (let i = 0; i < points.length; i += 1) {
            const p = points[i];
            const idStr = String(p.id);
            if (idStr.startsWith(clean)) {
                exactPrefix.push(p);
                if (exactPrefix.length >= MAX_RESULTS) break;
                continue;
            }
            if (exactPrefix.length + partial.length < MAX_RESULTS * 2) {
                if (idStr.includes(clean) || p.landuse.toLowerCase().includes(clean)) {
                    partial.push(p);
                }
            }
        }

        currentHits = [...exactPrefix, ...partial].slice(0, MAX_RESULTS);
        input.setAttribute('aria-expanded', 'true');
        resultsEl.hidden = false;

        if (!currentHits.length) {
            resultsEl.innerHTML = `<div class="search-empty">Tidak ditemukan titik untuk "${escapeHtml(query.trim())}".</div>`;
            return;
        }

        resultsEl.innerHTML = currentHits.map((p, idx) => `
            <button type="button" class="search-hit" role="option" data-hit-idx="${idx}">
                <span>
                    <strong class="mono">#${escapeHtml(p.id)}</strong>
                    <small>${escapeHtml(p.landuse)}</small>
                </span>
                ${riskBadge(p[method])}
            </button>
        `).join('');
    }

    input.addEventListener('input', () => render(input.value));
    input.addEventListener('focus', () => {
        if (input.value.trim()) render(input.value);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            event.stopPropagation();
            close();
        } else if (event.key === 'Enter' && currentHits.length) {
            event.preventDefault();
            pick(currentHits[0]);
        } else if (event.key === 'ArrowDown' && currentHits.length) {
            event.preventDefault();
            resultsEl.querySelector('.search-hit')?.focus();
        }
    });

    resultsEl.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-hit-idx]');
        if (!btn) return;
        const hit = currentHits[Number(btn.dataset.hitIdx)];
        if (hit) pick(hit);
    });

    resultsEl.addEventListener('keydown', (event) => {
        const items = [...resultsEl.querySelectorAll('.search-hit')];
        const idx = items.indexOf(document.activeElement);
        if (event.key === 'ArrowDown' && idx >= 0) {
            event.preventDefault();
            items[Math.min(idx + 1, items.length - 1)]?.focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (idx <= 0) input.focus();
            else items[idx - 1]?.focus();
        } else if (event.key === 'Escape') {
            event.stopPropagation();
            close();
            input.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!isOpen()) return;
        if (!input.closest('.map-command-bar')?.contains(event.target)) close();
    });

    return { close, isOpen };
}
