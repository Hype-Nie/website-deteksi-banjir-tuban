import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { getThemeColors } from './format';
import { downloadFilteredCsv, renderDossier } from './dossier';
import { initMapSearch } from './search';
import {
    boundsPadding,
    focusPointView,
    syncExportLinks,
    syncSegmentThumb,
    updateFilterBadge,
    updateSummaryStrip,
    updateVisibleCounts,
} from './map-hud';
import { showToast } from '../ui/motion';

export async function initMap() {
    const container = document.querySelector('#flood-map');
    const configEl = document.querySelector('#map-config');
    if (!container || !configEl) return;

    const config = JSON.parse(configEl.textContent);
    const loading = document.querySelector('#map-loading');
    const dossier = document.querySelector('#point-detail');
    const hoverTip = document.querySelector('#map-hover-tip');
    const filterToggle = document.querySelector('#filter-toggle');
    const filterSheet = document.querySelector('#filter-sheet');
    const filterBadge = document.querySelector('#filter-badge-count');
    const visibleCountEl = document.querySelector('#visible-count');
    const visibleMobileEl = document.querySelector('#visible-count-mobile');
    const methodLabelEl = document.querySelector('#rail-method-label');
    const cursorEl = document.querySelector('#map-cursor');
    const switchEl = document.querySelector('#method-switch');
    const landuseSelect = document.querySelector('#map-landuse');
    const transitionInput = document.querySelector('#transition-only');
    const disagreeInput = document.querySelector('#disagree-only');
    const exportLinks = ['#map-export', '#map-export-mobile'].map((s) => document.querySelector(s)).filter(Boolean);
    const riskInputs = [...document.querySelectorAll('[name="map-risk"]')];
    const methodButtons = [...document.querySelectorAll('[data-method]')];
    const basemapButtons = [...document.querySelectorAll('[data-basemap]')];
    const canHover = window.matchMedia('(hover: hover)').matches;

    const canvasRenderer = L.canvas({ padding: 0.5 });
    const map = L.map(container, { preferCanvas: true, renderer: canvasRenderer, zoomControl: false });

    const fitTuban = (fly = false) => {
        if (!Array.isArray(config.bounds) || config.bounds.length !== 2) {
            map.setView([-6.96, 111.9], 10);
            return;
        }
        const opts = boundsPadding();
        if (fly) map.flyToBounds(config.bounds, { ...opts, duration: 0.45 });
        else map.fitBounds(config.bounds, opts);
    };
    fitTuban(false);

    L.control.zoom({ position: 'bottomright' }).addTo(map);
    L.control.scale({ position: 'bottomright', imperial: false }).addTo(map);

    const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 18,
    }).addTo(map);
    container.classList.add('is-basemap-clean');

    let tileNoticeShown = false;
    tiles.on('tileerror', () => {
        if (tileNoticeShown) return;
        tileNoticeShown = true;
        const notice = document.createElement('div');
        notice.className = 'tile-notice';
        notice.textContent = 'Peta dasar tidak dapat dimuat. Titik sampel tetap ditampilkan.';
        container.parentElement.append(notice);
    });

    function setFilterOpen(open) {
        if (!filterSheet || !filterToggle) return;
        filterSheet.classList.toggle('is-collapsed', !open);
        filterToggle.setAttribute('aria-expanded', String(open));
    }
    setFilterOpen(!window.matchMedia('(max-width: 760px)').matches);
    filterToggle?.addEventListener('click', () => setFilterOpen(filterSheet.classList.contains('is-collapsed')));

    basemapButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.basemap;
            container.classList.toggle('is-basemap-clean', target === 'clean');
            basemapButtons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.basemap === target)));
        });
    });

    map.on('mousemove', (event) => {
        if (cursorEl) cursorEl.textContent = `${event.latlng.lat.toFixed(5)}, ${event.latlng.lng.toFixed(5)}`;
        if (hoverTip && !hoverTip.hidden) {
            hoverTip.style.insetInlineStart = `${event.containerPoint.x}px`;
            hoverTip.style.insetBlockStart = `${event.containerPoint.y}px`;
        }
    });

    const pointsLayer = L.layerGroup().addTo(map);
    const highlightHalo = L.circleMarker([0, 0], {
        renderer: canvasRenderer, radius: 13, weight: 0, fillOpacity: 0.22, interactive: false,
    });
    const highlightRing = L.circleMarker([0, 0], {
        renderer: canvasRenderer, radius: 7.5, weight: 2.5, fillOpacity: 0.95, interactive: false,
    });

    let points = [];
    let markers = [];
    let filtered = [];
    let method = config.initialMethod === 'fcm' ? 'fcm' : 'kmeans';
    let selected = null;
    let palette = getThemeColors();
    let initialized = false;

    dossier.setAttribute('aria-hidden', 'true');
    transitionInput.checked = Boolean(config.initialTransition);
    disagreeInput.checked = Boolean(config.initialDisagree);

    function syncMethodButtons() {
        let activeBtn = null;
        methodButtons.forEach((btn) => {
            const active = btn.dataset.method === method;
            btn.setAttribute('aria-pressed', String(active));
            if (active) activeBtn = btn;
        });
        syncSegmentThumb(switchEl, activeBtn);
        if (methodLabelEl) methodLabelEl.textContent = method === 'fcm' ? 'FCM' : 'K-Means';
    }

    if (switchEl && 'ResizeObserver' in window) {
        new ResizeObserver(() => syncSegmentThumb(switchEl, methodButtons.find((b) => b.dataset.method === method))).observe(switchEl);
    }

    function updateHighlight() {
        if (!selected) {
            highlightHalo.remove();
            highlightRing.remove();
            return;
        }
        const tone = palette[selected[method]];
        highlightHalo.setLatLng([selected.lat, selected.lng]).setStyle({ fillColor: tone });
        highlightRing.setLatLng([selected.lat, selected.lng]).setStyle({ color: palette.ink, fillColor: tone });
        if (!map.hasLayer(highlightHalo)) highlightHalo.addTo(map);
        if (!map.hasLayer(highlightRing)) highlightRing.addTo(map);
        highlightHalo.bringToFront();
        highlightRing.bringToFront();
    }

    function selectPoint(point) {
        selected = point;
        if (hoverTip) hoverTip.hidden = true;
        renderDossier(dossier, point, { datasetUrl: config.datasetUrl, onClear: () => selectPoint(null) });
        filterSheet?.classList.toggle('is-quiet', Boolean(point));
        if (point && window.matchMedia('(max-width: 960px)').matches) setFilterOpen(false);
        updateHighlight();
    }

    function resetAllFilters() {
        riskInputs.forEach((i) => { i.checked = true; });
        landuseSelect.value = '';
        transitionInput.checked = false;
        disagreeInput.checked = false;
        applyFilters();
    }

    function applyFilters() {
        const state = {
            method,
            activeRisks: new Set(riskInputs.filter((i) => i.checked).map((i) => i.value)),
            landuse: landuseSelect.value,
            transitionOnly: transitionInput.checked,
            disagreeOnly: disagreeInput.checked,
        };
        updateFilterBadge(filterBadge, state);

        filtered = [];
        pointsLayer.clearLayers();
        for (let i = 0; i < points.length; i += 1) {
            const p = points[i];
            const tier = p[method];
            if (!state.activeRisks.has(tier) || (state.landuse && p.landuse !== state.landuse) || (state.transitionOnly && !p.transition) || (state.disagreeOnly && !p.disagree)) {
                continue;
            }
            markers[i].setStyle({ fillColor: palette[tier], color: palette.surface });
            pointsLayer.addLayer(markers[i]);
            filtered.push(p);
        }

        updateVisibleCounts(visibleCountEl, visibleMobileEl, filtered.length, initialized);
        updateSummaryStrip(points, method, initialized);
        syncExportLinks(exportLinks, config.exportUrl, state);
        updateHighlight();
        initialized = true;

        loading.hidden = filtered.length > 0;
        if (filtered.length === 0) {
            loading.textContent = 'Tidak ada titik yang cocok dengan filter aktif. Klik Reset filter.';
        }
    }

    const search = initMapSearch({
        input: document.querySelector('#map-search'),
        resultsEl: document.querySelector('#search-results'),
        getPoints: () => points,
        getMethod: () => method,
        onPick: (point) => {
            if (!filtered.some((p) => p.id === point.id)) {
                resetAllFilters();
                showToast(`Filter direset untuk menampilkan Titik #${point.id}`);
            }
            selectPoint(point);
            focusPointView(map, point, true);
        },
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && selected && !search.isOpen()) selectPoint(null);
    });
    exportLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            const count = riskInputs.filter((i) => i.checked).length;
            if (count === 3 || count === 1) return;
            event.preventDefault();
            downloadFilteredCsv(filtered);
        });
    });
    methodButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            method = btn.dataset.method;
            syncMethodButtons();
            applyFilters();
        });
    });
    [...riskInputs, landuseSelect, transitionInput, disagreeInput].forEach((el) => el.addEventListener('change', applyFilters));
    document.querySelector('#reset-filters')?.addEventListener('click', resetAllFilters);
    document.querySelectorAll('[data-reset-map]').forEach((btn) => btn.addEventListener('click', () => fitTuban(true)));
    window.addEventListener('tuban:themechange', () => {
        palette = getThemeColors();
        if (points.length) applyFilters();
    });

    syncMethodButtons();

    try {
        const response = await fetch(config.pointsUrl, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Data titik belum dapat dimuat dari server.');
        points = (await response.json()).data;

        markers = points.map((p) => {
            const marker = L.circleMarker([p.lat, p.lng], {
                renderer: canvasRenderer, radius: 3.6, weight: 0.4, color: palette.surface,
                fillColor: palette[p[method]], fillOpacity: 0.9,
            });
            marker.on('click', () => selectPoint(p));
            if (canHover && hoverTip) {
                marker.on('mouseover', (ev) => {
                    hoverTip.textContent = `#${p.id} · ${p[method]} · ${p.landuse}`;
                    hoverTip.style.insetInlineStart = `${ev.containerPoint.x}px`;
                    hoverTip.style.insetBlockStart = `${ev.containerPoint.y}px`;
                    hoverTip.hidden = false;
                });
                marker.on('mouseout', () => { hoverTip.hidden = true; });
            }
            return marker;
        });

        applyFilters();

        if (config.pointId) {
            const focus = points.find((p) => String(p.id) === String(config.pointId));
            if (focus) {
                selectPoint(focus);
                focusPointView(map, focus, false);
            }
        }
    } catch (error) {
        loading.hidden = false;
        loading.textContent = `${error.message} Muat ulang halaman untuk mencoba lagi.`;
    }
}
