import { apiGet } from '../api.js';
import { $, $$, clear, el, setStatus, downloadBlob } from '../dom.js';
import {
    renderTdiChart,
    renderEmergenciesStackedBar,
    renderPreventionDonut,
    renderCorrelationChart,
} from '../charts.js';
import { exportVisualization } from '../export.js';
import { downloadCsv } from '../csv.js';
import { buildHtmlReport, buildCsvReport } from '../report.js';
import '../nav.js';

const state = {
    svg: { correlation: null, tdi: null, emergencies: null, prevention: null },
    stats: null,
    appliedDrugId: null,
};

const CHART_KEYS = ['correlation', 'tdi', 'emergencies', 'prevention'];
const EXPORT_FORMATS = ['png', 'webp', 'svg'];
const NUMBER_FMT = new Intl.NumberFormat('ro-RO');
const fmt = n => (n === null || n === undefined || n === '') ? '' : NUMBER_FMT.format(Number(n) || 0);

async function init() {
    await loadDrugs();
    restoreFiltersFromHash();
    $('#filterForm').addEventListener('submit', onFilterSubmit);
    for (const key of CHART_KEYS) {
        for (const format of EXPORT_FORMATS) {
            const btn = $(`#${key}${format[0].toUpperCase() + format.slice(1)}`);
            btn?.addEventListener('click', () => onExportImage(key, format));
        }
    }
    $('#tdiCsv').addEventListener('click', () => onExportCsv('tdi'));
    $('#emergenciesCsv').addEventListener('click', () => onExportCsv('emergencies'));
    $('#preventionCsv').addEventListener('click', () => onExportCsv('prevention'));
    $('#reportHtml').addEventListener('click', onDownloadReport);
    $('#reportCsv').addEventListener('click', onDownloadCsvReport);
    for (const cb of $$('#correlationSeries input[type="checkbox"]')) {
        cb.addEventListener('change', renderCorrelation);
    }
    window.addEventListener('hashchange', onHashChange);
    await loadStats();
}

function restoreFiltersFromHash() {
    const params = new URLSearchParams(location.hash.replace(/^#/, ''));
    if (params.has('start')) $('#startYear').value = params.get('start');
    if (params.has('end')) $('#endYear').value = params.get('end');
    if (params.has('drug')) $('#drug').value = params.get('drug');
}

function writeFiltersToHash() {
    const f = currentFilters();
    const params = new URLSearchParams();
    if (f.start_year) params.set('start', f.start_year);
    if (f.end_year) params.set('end', f.end_year);
    if (f.drug_id) params.set('drug', f.drug_id);
    const next = `#${params.toString()}`;
    if (location.hash !== next) {
        history.replaceState(null, '', next);
    }
}

let suppressHashLoad = false;
function onHashChange() {
    if (suppressHashLoad) { suppressHashLoad = false; return; }
    restoreFiltersFromHash();
    loadStats();
}

function enableExports() {
    for (const btn of $$('[data-needs-data]')) btn.disabled = false;
}

function visibleCorrelationKeys() {
    return $$('#correlationSeries input[type="checkbox"]:checked').map(cb => cb.value);
}

function renderCorrelation() {
    if (!state.stats) return;
    state.svg.correlation = renderCorrelationChart(
        $('#correlationChart'),
        state.stats,
        {
            visibleKeys: visibleCorrelationKeys(),
            drugSelected: !!state.appliedDrugId,
        }
    );
}

function currentFilters() {
    return {
        start_year: $('#startYear').value,
        end_year: $('#endYear').value,
        drug_id: $('#drug').value || null,
    };
}

function currentDrugLabel() {
    const select = $('#drug');
    return select.value ? select.options[select.selectedIndex]?.textContent : 'Toate';
}

function onDownloadReport() {
    if (!state.stats) {
        setStatus($('#status'), 'Genereaza intai statisticile inainte de export.', 'error');
        return;
    }
    try {
        const html = buildHtmlReport({
            stats: state.stats,
            filters: currentFilters(),
            svgNodes: state.svg,
            drugLabel: currentDrugLabel(),
        });
        const blob = new Blob(['﻿', html], { type: 'text/html;charset=utf-8' });
        const f = currentFilters();
        downloadBlob(blob, `raport-drug-explorer-${f.start_year}-${f.end_year}.html`);
        setStatus($('#status'), 'Raport HTML descarcat.', 'success');
    } catch (err) {
        setStatus($('#status'), `Eroare la generarea raportului: ${err.message}`, 'error');
    }
}

function onDownloadCsvReport() {
    if (!state.stats) {
        setStatus($('#status'), 'Genereaza intai statisticile inainte de export.', 'error');
        return;
    }
    try {
        const csv = buildCsvReport({
            stats: state.stats,
            filters: currentFilters(),
            drugLabel: currentDrugLabel(),
        });
        const blob = new Blob(['﻿', csv], { type: 'text/csv;charset=utf-8' });
        const f = currentFilters();
        downloadBlob(blob, `raport-drug-explorer-${f.start_year}-${f.end_year}.csv`);
        setStatus($('#status'), 'Raport CSV descarcat.', 'success');
    } catch (err) {
        setStatus($('#status'), `Eroare la generarea raportului: ${err.message}`, 'error');
    }
}

async function loadDrugs() {
    try {
        const res = await apiGet('get_filters');
        const select = $('#drug');
        for (const drug of res.data?.drugs ?? []) {
            const opt = document.createElement('option');
            opt.value = drug.id;
            opt.textContent = drug.name;
            select.appendChild(opt);
        }
    } catch (err) {
        setStatus($('#status'), `Eroare la incarcarea drogurilor: ${err.message}`, 'error');
    }
}

async function onFilterSubmit(event) {
    event.preventDefault();
    await loadStats();
}

async function loadStats() {
    const start = $('#startYear').value;
    const end = $('#endYear').value;
    const drugId = $('#drug').value;

    if (Number(start) > Number(end)) {
        setStatus($('#status'), 'Anul de inceput nu poate fi mai mare decat anul de sfarsit.', 'error');
        return;
    }

    const params = { start_year: start, end_year: end };
    if (drugId) params.drug_id = drugId;

    setStatus($('#status'), 'Se incarca datele...', 'info');
    try {
        const res = await apiGet('get_stats', params);
        state.stats = res.data ?? {};
        state.appliedDrugId = drugId || null;
        renderCorrelation();
        state.svg.tdi = renderTdiChart($('#tdiChart'), state.stats.consumption_tdi || []);
        state.svg.emergencies = renderEmergenciesStackedBar($('#emergenciesChart'), state.stats.medical_emergencies || []);
        state.svg.prevention = renderPreventionDonut($('#preventionChart'), state.stats.prevention || []);
        renderEmergenciesTable(state.stats.medical_emergencies || []);
        renderPreventionSummary(state.stats.prevention || []);
        enableExports();
        suppressHashLoad = true;
        writeFiltersToHash();
        setStatus($('#status'), 'Date incarcate cu succes.', 'success');
    } catch (err) {
        setStatus($('#status'), `Eroare la incarcarea datelor: ${err.message}`, 'error');
    }
}

function renderPreventionSummary(rows) {
    const container = clear($('#preventionSrTable'));
    if (!rows.length) return;
    const totals = new Map();
    for (const r of rows) {
        const t = r.type || 'Necategorisit';
        totals.set(t, (totals.get(t) || 0) + (Number(r.total_participants) || 0));
    }
    const grand = Array.from(totals.values()).reduce((a, b) => a + b, 0);
    if (grand === 0) return;
    const table = el('table');
    table.appendChild(el('caption', {}, ['Mix participanti la campanii de prevenire']));
    table.appendChild(el('thead', {}, [
        el('tr', {}, [
            el('th', {}, ['Tip']),
            el('th', {}, ['Total participanti']),
            el('th', {}, ['Procent']),
        ]),
    ]));
    const tbody = el('tbody');
    for (const [type, total] of totals) {
        tbody.appendChild(el('tr', {}, [
            el('td', {}, [type]),
            el('td', {}, [fmt(total)]),
            el('td', {}, [`${((total / grand) * 100).toFixed(1)}%`]),
        ]));
    }
    table.appendChild(tbody);
    container.appendChild(table);
}

function renderEmergenciesTable(rows) {
    const container = clear($('#emergenciesTable'));
    if (!rows.length) {
        container.appendChild(el('p', { class: 'muted' }, ['Nu exista date pentru filtrele selectate.']));
        return;
    }
    const table = el('table');
    const thead = el('thead', {}, [
        el('tr', {}, [
            el('th', {}, ['An']),
            el('th', {}, ['Categorie varsta']),
            el('th', {}, ['Total cazuri']),
        ])
    ]);
    const tbody = el('tbody');
    for (const row of rows) {
        tbody.appendChild(el('tr', {}, [
            el('td', {}, [row.year]),
            el('td', {}, [row.category_age ?? '-']),
            el('td', {}, [fmt(row.total_cases)]),
        ]));
    }
    table.appendChild(thead);
    table.appendChild(tbody);
    container.appendChild(table);
}

async function onExportImage(key, format) {
    const svg = state.svg[key];
    if (!svg) {
        setStatus($('#status'), 'Nu exista un grafic generat.', 'error');
        return;
    }
    try {
        await exportVisualization(svg, format, `${key}-stats.${format}`);
    } catch (err) {
        setStatus($('#status'), `Eroare la export: ${err.message}`, 'error');
    }
}

function onExportCsv(kind) {
    if (!state.stats) {
        setStatus($('#status'), 'Nu exista date pentru export.', 'error');
        return;
    }
    if (kind === 'tdi') {
        const tdi = state.stats.consumption_tdi || [];
        const rows = [
            ['An', 'Categorie varsta', 'Tip tratament', 'Admiteri'],
            ...tdi.map(d => [d.year, d.category_age, d.treatment_type, d.total_admissions]),
        ];
        downloadCsv('tdi-stats.csv', rows);
        return;
    }
    if (kind === 'emergencies') {
        const em = state.stats.medical_emergencies || [];
        const rows = [
            ['An', 'Categorie varsta', 'Total cazuri'],
            ...em.map(d => [d.year, d.category_age, d.total_cases]),
        ];
        downloadCsv('urgente-medicale.csv', rows);
        return;
    }
    if (kind === 'prevention') {
        const pv = state.stats.prevention || [];
        const rows = [
            ['An', 'Tip', 'Total participanti', 'Total activitati'],
            ...pv.map(d => [d.year, d.type, d.total_participants, d.total_activities ?? '']),
        ];
        downloadCsv('campanii-prevenire.csv', rows);
    }
}

init();
