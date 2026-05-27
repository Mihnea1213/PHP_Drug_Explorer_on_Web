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
import { buildHtmlReport } from '../report.js';
import '../nav.js';

const state = {
    svg: { correlation: null, tdi: null, emergencies: null, prevention: null },
    stats: null,
};

const CHART_KEYS = ['correlation', 'tdi', 'emergencies', 'prevention'];
const EXPORT_FORMATS = ['png', 'webp', 'svg'];

async function init() {
    await loadDrugs();
    $('#filterForm').addEventListener('submit', onFilterSubmit);
    for (const key of CHART_KEYS) {
        for (const fmt of EXPORT_FORMATS) {
            const btn = $(`#${key}${fmt[0].toUpperCase() + fmt.slice(1)}`);
            btn?.addEventListener('click', () => onExportImage(key, fmt));
        }
    }
    $('#tdiCsv').addEventListener('click', () => onExportCsv('tdi'));
    $('#emergenciesCsv').addEventListener('click', () => onExportCsv('emergencies'));
    $('#preventionCsv').addEventListener('click', () => onExportCsv('prevention'));
    $('#reportHtml').addEventListener('click', onDownloadReport);
    for (const cb of $$('#correlationSeries input[type="checkbox"]')) {
        cb.addEventListener('change', renderCorrelation);
    }
    await loadStats();
}

function visibleCorrelationKeys() {
    return $$('#correlationSeries input[type="checkbox"]:checked').map(cb => cb.value);
}

function renderCorrelation() {
    if (!state.stats) return;
    state.svg.correlation = renderCorrelationChart(
        $('#correlationChart'),
        state.stats,
        { visibleKeys: visibleCorrelationKeys() }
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
        renderCorrelation();
        state.svg.tdi = renderTdiChart($('#tdiChart'), state.stats.consumption_tdi || []);
        state.svg.emergencies = renderEmergenciesStackedBar($('#emergenciesChart'), state.stats.medical_emergencies || []);
        state.svg.prevention = renderPreventionDonut($('#preventionChart'), state.stats.prevention || []);
        renderEmergenciesTable(state.stats.medical_emergencies || []);
        setStatus($('#status'), 'Date incarcate cu succes.', 'success');
    } catch (err) {
        setStatus($('#status'), `Eroare la incarcarea datelor: ${err.message}`, 'error');
    }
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
            el('td', {}, [row.total_cases]),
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
