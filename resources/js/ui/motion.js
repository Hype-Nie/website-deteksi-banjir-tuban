const activeFrames = new WeakMap();
let toastTimer = null;

export function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function formatCount(value, decimals, suffix) {
    const formatted = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(value);
    return suffix ? `${formatted}${suffix}` : formatted;
}

export function animateCounter(el, target, { decimals = 0, suffix = '', duration = 260 } = {}) {
    if (!el) return;
    const prev = activeFrames.get(el);
    if (prev) cancelAnimationFrame(prev);

    const end = Number(target);
    if (!Number.isFinite(end) || prefersReducedMotion() || duration <= 0) {
        el.textContent = formatCount(end, decimals, suffix);
        el.dataset.numVal = String(end);
        return;
    }

    const startRaw = Number(el.dataset.numVal);
    const parsedText = Number(el.textContent.replace(/[^\d,-]/g, '').replace(',', '.'));
    const start = Number.isFinite(startRaw) ? startRaw : (Number.isFinite(parsedText) ? parsedText : end);

    if (Math.abs(end - start) < 0.0001) {
        el.textContent = formatCount(end, decimals, suffix);
        el.dataset.numVal = String(end);
        return;
    }

    const t0 = performance.now();
    const step = (now) => {
        const progress = Math.min(1, (now - t0) / duration);
        const eased = 1 - (1 - progress) ** 3;
        const current = start + (end - start) * eased;
        el.textContent = formatCount(progress === 1 ? end : current, decimals, suffix);
        if (progress < 1) {
            activeFrames.set(el, requestAnimationFrame(step));
        } else {
            el.dataset.numVal = String(end);
            activeFrames.delete(el);
        }
    };
    activeFrames.set(el, requestAnimationFrame(step));
}

export function showToast(message) {
    const toast = document.querySelector('#toast-feedback');
    if (!toast) return;
    clearTimeout(toastTimer);
    toast.textContent = message;
    toast.classList.add('is-visible');
    toastTimer = setTimeout(() => {
        toast.classList.remove('is-visible');
    }, 2200);
}

export function initMotion() {
    window.addEventListener('pageswap', (event) => {
        if (!event.viewTransition) return;
        const dest = event.activation?.entry?.url || '';
        if (dest.includes('/ekspor')) {
            event.viewTransition.skipTransition();
        }
        event.viewTransition.finished.catch(() => {});
        event.viewTransition.ready?.catch(() => {});
    });

    window.addEventListener('pagereveal', (event) => {
        event.viewTransition?.finished?.catch(() => {});
        event.viewTransition?.ready?.catch(() => {});
    });

    document.querySelectorAll('.chart-line-draw').forEach((line) => {
        if (typeof line.getTotalLength === 'function') {
            const len = Math.ceil(line.getTotalLength());
            line.style.setProperty('--line-len', String(len));
        }
    });

    const reveals = [...document.querySelectorAll('[data-reveal]')];
    if (!reveals.length) return;

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        reveals.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    const runCountersIn = (container) => {
        container.querySelectorAll('[data-count]').forEach((el) => {
            if (el.dataset.counted) return;
            el.dataset.counted = '1';
            const target = Number(el.dataset.count);
            const decimals = Number(el.dataset.decimals || 0);
            const suffix = el.dataset.suffix || '';
            el.dataset.numVal = '0';
            animateCounter(el, target, { decimals, suffix, duration: 480 });
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                entry.target.classList.add('is-revealed');
                runCountersIn(entry.target);
                observer.unobserve(entry.target);
            }
        },
        { rootMargin: '60px 0px 60px 0px', threshold: 0.01 },
    );

    reveals.forEach((el) => observer.observe(el));
}
