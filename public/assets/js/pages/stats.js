import { apiGet } from '../api.js';
import { $, clear, el, setStatus } from '../dom.js';
import { renderTdiChart } from '../charts.js';
import { exportVisualization } from '../export.js';
import { downloadCsv } from '../csv.js';
import '../nav.js';

const state = {
    chartSvg: null,
    stats: null,
};

async function init() {
    await loadDrugs();
    $('#filterForm').addEventListener('submit', onFilterSubmit);
    $('#exportPng').addEventListener('click', () => onExportImage('png'));
    $('#exportWebp').addEventListener('click', () => onExportImage('webp'));
    $('#exportSvg').addEventListener('click', () => onExportImage('svg'));
    $('#exportCsv').addEventListener('click', () => onExportCsv('tdi'));
    $('#exportCsvEmergencies').addEventListener('click', () => onExportCsv('emergencies'));
    await loadStats();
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
        state.stats = res.data ?? { consumption_tdi: [], medical_emergencies: [] };
        state.chartSvg = renderTdiChart($('#chartContainer'), state.stats.consumption_tdi || []);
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

async function onExportImage(format) {
    if (!state.chartSvg) {
        setStatus($('#status'), 'Nu exista un grafic generat.', 'error');
        return;
    }
    try {
        await exportVisualization(state.chartSvg, format, `tdi-stats.${format}`);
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
    } else {
        const em = state.stats.medical_emergencies || [];
        const rows = [
            ['An', 'Categorie varsta', 'Total cazuri'],
            ...em.map(d => [d.year, d.category_age, d.total_cases]),
        ];
        downloadCsv('urgente-medicale.csv', rows);
    }
}

init();
