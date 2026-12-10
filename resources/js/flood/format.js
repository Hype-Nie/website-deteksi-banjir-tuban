export const TIERS = ['Tinggi', 'Sedang', 'Rendah'];

export function getThemeColors() {
    const styles = getComputedStyle(document.documentElement);
    const read = (prop, fallback) => styles.getPropertyValue(prop).trim() || fallback;
    return {
        Tinggi: read('--high', '#d92d4b'),
        Sedang: read('--medium-fill', '#e08b19'),
        Rendah: read('--low', '#0f8c68'),
        ink: read('--ink', '#09090b'),
        surface: read('--surface', '#ffffff'),
        accent: read('--accent', '#3448a8'),
    };
}

export function formatNumber(value, digits = 0) {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(value);
}

export function formatInt(value) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
}

export function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[char]));
}

export function riskBadge(tier) {
    const slug = String(tier).toLowerCase();
    return `<span class="risk-badge risk-badge-${escapeHtml(slug)}"><span class="risk-mark risk-mark-${escapeHtml(slug)}" aria-hidden="true"></span>${escapeHtml(tier)}</span>`;
}

export function membershipBars(point) {
    const rows = TIERS.map((tier) => {
        const val = Number(point.membership[tier] ?? 0);
        const slug = tier.toLowerCase();
        return `
            <div>
                <div class="membership-row-head">
                    <span>${tier}</span>
                    <strong class="mono">${formatNumber(val, 2)}%</strong>
                </div>
                <div class="membership-track">
                    <span class="seg-${slug}" style="width: ${Math.max(0, Math.min(100, val))}%"></span>
                </div>
            </div>
        `;
    }).join('');
    return `<div class="membership-list">${rows}</div>`;
}

export function sanitizeCsvText(value) {
    const str = String(value);
    return /^[=+\-@\t\r]/.test(str) ? `'${str}` : str;
}
