function linkError(el, shown) {
    const errorId = el.dataset?.error;
    if (!errorId) return;
    const ids = (el.getAttribute('aria-describedby') || '')
        .split(/\s+/)
        .filter((id) => id && id !== errorId);
    if (shown) ids.push(errorId);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
    else el.removeAttribute('aria-describedby');
}

function spokenText(node) {
    const copy = node.cloneNode(true);
    copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
    copy.querySelectorAll('[role="img"][aria-label]').forEach((n) => {
        n.replaceWith(`${n.getAttribute('aria-label')}: `);
    });
    return copy.textContent.replace(/\s+/g, ' ').trim();
}

export function initValidation(root = document) {
    const controls = root.querySelectorAll('form[novalidate] input, form[novalidate] select, form[novalidate] textarea');
    if (!controls.length) return;

    const supportsUserInvalid = CSS.supports('selector(:user-invalid)');
    const dirtyState = new WeakMap();
    const flagged = new WeakSet();
    const announced = new WeakSet();

    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.className = 'visually-hidden';
    document.body.append(announcer);

    let announceTimer = null;
    let announcedField = null;

    function announceError(el) {
        const error = el.dataset?.error ? document.getElementById(el.dataset.error) : null;
        if (!error) return;
        const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
        clearTimeout(announceTimer);
        announcer.textContent = '';
        announcedField = el;
        announceTimer = setTimeout(() => {
            announcer.textContent = label + spokenText(error);
        }, 500);
    }

    function syncAria(el, announce = false, forceFallbackCheck = false) {
        if (!el?.matches?.('input, select, textarea') || el.type === 'hidden') return;
        let invalid = false;

        if (supportsUserInvalid) {
            invalid = el.matches(':user-invalid') || (forceFallbackCheck && !el.validity.valid);
            if (forceFallbackCheck && !el.validity.valid) {
                el.classList.add('user-invalid-fallback');
            } else if (el.validity.valid) {
                el.classList.remove('user-invalid-fallback');
            }
        } else {
            const state = dirtyState.get(el);
            const active = forceFallbackCheck || (state?.hasInteracted && state?.hasBlurred);
            invalid = Boolean(active && !el.validity.valid);
            el.classList.toggle('user-invalid-fallback', invalid);
            el.classList.toggle('user-valid-fallback', Boolean(active && el.validity.valid));
        }

        if (invalid) {
            if (announce && !announced.has(el)) {
                announceError(el);
                announced.add(el);
            }
            el.setAttribute('aria-invalid', 'true');
            linkError(el, true);
            flagged.add(el);
        } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
            el.setAttribute('aria-invalid', 'false');
            linkError(el, false);
            flagged.delete(el);
            announced.delete(el);
            if (announcedField === el) {
                clearTimeout(announceTimer);
                announcer.textContent = '';
            }
        }
    }

    controls.forEach((el) => {
        if (el.type !== 'hidden') syncAria(el, false);
    });

    root.addEventListener('blur', (event) => {
        const el = event.target;
        if (!el?.matches?.('form[novalidate] input, form[novalidate] select, form[novalidate] textarea')) return;
        const state = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
        state.hasBlurred = true;
        dirtyState.set(el, state);
        syncAria(el, true);
    }, true);

    root.addEventListener('input', (event) => {
        const el = event.target;
        if (!el?.matches?.('form[novalidate] input, form[novalidate] textarea')) return;
        const state = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
        state.hasInteracted = true;
        dirtyState.set(el, state);
        if (el.hasAttribute('aria-invalid')) syncAria(el, false);
    });

    root.addEventListener('change', (event) => {
        const el = event.target;
        if (!el?.matches?.('form[novalidate] select, form[novalidate] input')) return;
        const state = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
        state.hasInteracted = true;
        state.hasBlurred = true;
        dirtyState.set(el, state);
        syncAria(el, true);
    }, true);

    root.addEventListener('reset', (event) => {
        const form = event.target;
        if (!form?.matches?.('form[novalidate]')) return;
        setTimeout(() => {
            [...form.elements].forEach((el) => {
                dirtyState.delete(el);
                el.classList.remove('user-invalid-fallback', 'user-valid-fallback');
                syncAria(el, false);
            });
        });
    }, true);

    root.addEventListener('tuban:validate-form', (event) => {
        const form = event.target;
        if (!form?.elements) return;
        [...form.elements].forEach((el) => {
            if (el.matches?.('input, select, textarea') && el.type !== 'hidden') {
                dirtyState.set(el, { hasInteracted: true, hasBlurred: true });
                announced.add(el);
                syncAria(el, false, true);
            }
        });
    }, true);
}
