const STORAGE_KEY = 'color-scheme';
const DARK_QUERY = '(prefers-color-scheme: dark)';

function readStoredScheme() {
    try {
        const value = localStorage.getItem(STORAGE_KEY);
        return value === 'light' || value === 'dark' ? value : null;
    } catch {
        return null;
    }
}

function writeStoredScheme(value) {
    try {
        if (value === null) localStorage.removeItem(STORAGE_KEY);
        else localStorage.setItem(STORAGE_KEY, value);
    } catch {
        // Apply in-memory even if storage is blocked.
    }
}

function getSystemScheme() {
    return window.matchMedia(DARK_QUERY).matches ? 'dark' : 'light';
}

function applyScheme(meta, stored) {
    meta.content = stored ?? 'light dark';
    window.dispatchEvent(new CustomEvent('tuban:themechange'));
}

export function initThemeToggle() {
    const toggle = document.querySelector('#theme-toggle');
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (!toggle || !meta) return;

    let animTimer = null;

    toggle.addEventListener('click', () => {
        const system = getSystemScheme();
        const rendered = readStoredScheme()
            ?? (meta.content === 'light' || meta.content === 'dark' ? meta.content : system);
        const target = rendered === 'dark' ? 'light' : 'dark';
        const nextStored = target === system ? null : target;

        writeStoredScheme(nextStored);
        applyScheme(meta, nextStored);

        clearTimeout(animTimer);
        toggle.classList.remove('is-switching');
        void toggle.offsetWidth;
        toggle.classList.add('is-switching');
        animTimer = setTimeout(() => toggle.classList.remove('is-switching'), 380);
    });

    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) applyScheme(meta, readStoredScheme());
    });

    window.matchMedia(DARK_QUERY).addEventListener('change', () => {
        window.dispatchEvent(new CustomEvent('tuban:themechange'));
    });
}
