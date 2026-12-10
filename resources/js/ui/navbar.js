export function initNavbar() {
    const header = document.querySelector('#site-header');
    const inner = header?.querySelector('.header-inner');
    const menu = document.querySelector('#site-menu');
    if (!header || !inner || !menu) return;

    let lastHeaderWidth = 0;

    function isPopoverOpen() {
        try {
            return menu.matches(':popover-open');
        } catch {
            return false;
        }
    }

    function updateLayout(force = false) {
        const currentWidth = header.clientWidth;
        const currentlyWide = header.classList.contains('is-wide');

        // While collapsed, only remeasure when the header grows to avoid thrashing.
        if (!force && !currentlyWide && currentWidth <= lastHeaderWidth) {
            lastHeaderWidth = currentWidth;
            return;
        }
        lastHeaderWidth = currentWidth;

        const wasOpen = !currentlyWide && isPopoverOpen();
        header.classList.add('is-measuring');
        header.classList.add('is-wide');
        menu.removeAttribute('popover');

        const fitsInline = inner.scrollWidth <= inner.clientWidth + 1;

        if (!fitsInline) {
            header.classList.remove('is-wide');
            menu.setAttribute('popover', 'auto');
            if (wasOpen && typeof menu.showPopover === 'function') {
                try {
                    menu.showPopover();
                } catch {
                    // Ignore if browser rejects re-opening during layout transition.
                }
            }
        }

        requestAnimationFrame(() => {
            header.classList.remove('is-measuring');
        });
    }

    const observer = new ResizeObserver(() => updateLayout(false));
    observer.observe(header);
    observer.observe(menu);

    if (document.fonts?.ready) {
        document.fonts.ready.then(() => updateLayout(true));
    }

    updateLayout(true);
}
