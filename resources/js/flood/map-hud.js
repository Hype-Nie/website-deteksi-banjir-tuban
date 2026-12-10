import { TIERS, formatInt, formatNumber } from './format';
import { animateCounter } from '../ui/motion';

export function syncSegmentThumb(switchEl, activeBtn) {
    if (!switchEl || !activeBtn) return;
    switchEl.style.setProperty('--thumb-x', `${activeBtn.offsetLeft - 3}px`);
    switchEl.style.setProperty('--thumb-w', `${activeBtn.offsetWidth}px`);
}

export function boundsPadding() {
    if (window.matchMedia('(min-width: 961px)').matches) {
        return { paddingTopLeft: [336, 76], paddingBottomRight: [44, 108] };
    }
    return { paddingTopLeft: [20, 74], paddingBottomRight: [20, 92] };
}

export function focusPointView(map, point, fly = true) {
    const zoom = 14;
    let target = [point.lat, point.lng];

    // Shift center slightly south on narrow screens so the selected marker stays visible above the bottom sheet.
    if (window.matchMedia('(max-width: 960px)').matches) {
        const projected = map.project(target, zoom);
        const offsetY = Math.round(map.getSize().y * 0.24);
        const shifted = map.unproject([projected.x, projected.y + offsetY], zoom);
        target = [shifted.lat, shifted.lng];
    }

    if (fly) map.flyTo(target, zoom, { duration: 0.45 });
    else map.setView(target, zoom);
}

export function updateSummaryStrip(points, method, animate) {
    if (!points.length) return;
    const counts = { Tinggi: 0, Sedang: 0, Rendah: 0 };
    for (const p of points) counts[p[method]] += 1;

    for (const tier of TIERS) {
        const slug = tier.toLowerCase();
        const pct = (counts[tier] / points.length) * 100;
        const countEl = document.querySelector(`#count-${slug}`);
        const pctEl = document.querySelector(`#percent-${slug}`);
        const segEl = document.querySelector(`#seg-${slug}`);
        const railEl = document.querySelector(`[data-tier-count="${tier}"]`);
        if (animate) {
            animateCounter(countEl, counts[tier], { duration: 220 });
            animateCounter(railEl, counts[tier], { duration: 220 });
        } else {
            if (countEl) { countEl.textContent = formatInt(counts[tier]); countEl.dataset.numVal = String(counts[tier]); }
            if (railEl) { railEl.textContent = formatInt(counts[tier]); railEl.dataset.numVal = String(counts[tier]); }
        }
        if (pctEl) pctEl.textContent = `${formatNumber(pct, 1)}%`;
        if (segEl) segEl.style.width = `${pct.toFixed(4)}%`;
    }
}

export function updateVisibleCounts(desktopEl, mobileEl, total, animate) {
    if (animate) {
        animateCounter(desktopEl, total, { duration: 200 });
    } else if (desktopEl) {
        desktopEl.textContent = formatInt(total);
        desktopEl.dataset.numVal = String(total);
    }
    if (mobileEl) mobileEl.textContent = formatInt(total);
}

export function updateFilterBadge(badgeEl, { activeRisks, landuse, transitionOnly, disagreeOnly }) {
    if (!badgeEl) return;
    const count = (activeRisks.size < 3 ? 1 : 0) + (landuse ? 1 : 0) + (transitionOnly ? 1 : 0) + (disagreeOnly ? 1 : 0);
    badgeEl.hidden = count === 0;
    badgeEl.textContent = String(count);
}

export function syncExportLinks(links, exportUrl, { method, activeRisks, landuse, transitionOnly, disagreeOnly }) {
    const params = new URLSearchParams({ method });
    if (landuse) params.set('landuse', landuse);
    if (transitionOnly) params.set('transition', '1');
    if (disagreeOnly) params.set('disagree', '1');
    if (activeRisks.size === 1) params.set('risk', [...activeRisks][0]);
    const href = `${exportUrl}?${params.toString()}`;
    links.forEach((link) => { link.href = href; });
}
