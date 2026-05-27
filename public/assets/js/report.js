import { toCsv } from './csv.js';

function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value).replace(/[&<>"']/g, ch => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[ch]);
}

function serializeSvg(svgNode) {
    if (!svgNode) return '';
    const clone = svgNode.cloneNode(true);
    if (!clone.getAttribute('xmlns')) clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    if (!clone.getAttribute('xmlns:xlink')) clone.setAttribute('xmlns:xlink', 'http://www.w3.org/1999/xlink');
    return new XMLSerializer().serializeToString(clone);
}

function tableHead(headers) {
    return `<tr>${headers.map(h => `<th>${escapeHtml(h)}</th>`).join('')}</tr>`;
}

function tableBody(rows) {
    return rows.map(row =>
        `<tr>${row.map(cell => `<td>${escapeHtml(cell)}</td>`).join('')}</tr>`
    ).join('');
}

function section(title, svgHtml, tableHtml) {
    return `
<section>
    <h2>${escapeHtml(title)}</h2>
    ${svgHtml ? `<figure>${svgHtml}</figure>` : ''}
    ${tableHtml}
</section>`;
}

function tableOrEmpty(headers, dataRows) {
    if (!dataRows.length) {
        return '<p class="empty">Nu exista date pentru aceasta sectiune.</p>';
    }
    return `<table>
    <thead>${tableHead(headers)}</thead>
    <tbody>${tableBody(dataRows)}</tbody>
</table>`;
}

export function buildCsvReport({ stats, filters, drugLabel }) {
    const tdi = stats.consumption_tdi || [];
    const em = stats.medical_emergencies || [];
    const sz = stats.seizures || [];
    const off = stats.offences || [];
    const pv = stats.prevention || [];

    const rows = [
        ['Sectiune', 'An', 'Cheie', 'Valoare'],
        ['# Filtre', `${filters.start_year}-${filters.end_year}`, `Drog: ${drugLabel || 'Toate'}`, ''],
    ];

    for (const r of tdi) {
        rows.push(['TDI', r.year, `${r.category_age ?? ''} | ${r.treatment_type ?? ''}`, r.total_admissions]);
    }
    for (const r of em) {
        rows.push(['Urgente medicale', r.year, r.category_age ?? '', r.total_cases]);
    }
    for (const r of sz) {
        rows.push(['Confiscari', r.year, r.unit ?? '', r.total]);
    }
    for (const r of off) {
        rows.push(['Infractiuni', r.year, r.category ?? '', r.total]);
    }
    for (const r of pv) {
        rows.push(['Prevenire', r.year, `${r.type ?? ''} | participanti`, r.total_participants]);
        if (r.total_activities !== null && r.total_activities !== undefined && r.total_activities !== '') {
            rows.push(['Prevenire', r.year, `${r.type ?? ''} | activitati`, r.total_activities]);
        }
    }

    return toCsv(rows);
}

export function buildHtmlReport({ stats, filters, svgNodes, drugLabel }) {
    const generatedAt = new Date().toLocaleString('ro-RO');
    const tdi = stats.consumption_tdi || [];
    const em = stats.medical_emergencies || [];
    const sz = stats.seizures || [];
    const off = stats.offences || [];
    const pv = stats.prevention || [];

    const meta = `Perioada: ${escapeHtml(filters.start_year)}–${escapeHtml(filters.end_year)} · ` +
        `Drog: ${escapeHtml(drugLabel || 'Toate')} · ` +
        `Generat: ${escapeHtml(generatedAt)}`;

    const correlationSection = svgNodes?.correlation
        ? `
<section>
    <h2>Vedere de ansamblu — corelatii normalizate</h2>
    <p class="muted">Toate seriile sunt scalate la 0–100% din varful propriu pe perioada selectata.</p>
    <figure>${serializeSvg(svgNodes.correlation)}</figure>
</section>`
        : '';

    const tdiSection = section(
        'Admiteri la tratament (TDI)',
        serializeSvg(svgNodes?.tdi),
        tableOrEmpty(
            ['An', 'Categorie varsta', 'Tip tratament', 'Admiteri'],
            tdi.map(d => [d.year, d.category_age, d.treatment_type, d.total_admissions])
        )
    );

    const emSection = section(
        'Urgente medicale',
        serializeSvg(svgNodes?.emergencies),
        tableOrEmpty(
            ['An', 'Categorie varsta', 'Total cazuri'],
            em.map(d => [d.year, d.category_age, d.total_cases])
        )
    );

    const szSection = section(
        'Confiscari',
        '',
        tableOrEmpty(
            ['An', 'Unitate de masura', 'Cantitate totala'],
            sz.map(d => [d.year, d.unit, d.total])
        )
    );

    const offSection = section(
        'Infractiuni',
        '',
        tableOrEmpty(
            ['An', 'Categorie', 'Total'],
            off.map(d => [d.year, d.category, d.total])
        )
    );

    const pvSection = section(
        'Campanii de prevenire',
        serializeSvg(svgNodes?.prevention),
        tableOrEmpty(
            ['An', 'Tip', 'Total participanti', 'Total activitati'],
            pv.map(d => [d.year, d.type, d.total_participants, d.total_activities ?? ''])
        )
    );

    return `<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Raport Drug Explorer ${escapeHtml(filters.start_year)}-${escapeHtml(filters.end_year)}</title>
<style>
  body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; max-width: 1000px; margin: 0 auto; padding: 32px 24px; color: #1a2332; line-height: 1.5; }
  h1 { margin: 0 0 4px; font-size: 1.5rem; }
  .meta { color: #5c6b80; margin: 0 0 32px; font-size: 0.9rem; }
  h2 { border-bottom: 1px solid #d8dee6; padding-bottom: 6px; margin-top: 32px; font-size: 1.15rem; }
  table { width: 100%; border-collapse: collapse; margin: 12px 0 16px; font-size: 0.9rem; }
  th, td { padding: 8px 10px; border-bottom: 1px solid #d8dee6; text-align: left; }
  th { background: #f0f3f7; font-weight: 600; }
  figure { margin: 16px 0; }
  figure svg { max-width: 100%; height: auto; display: block; }
  .empty { color: #5c6b80; font-style: italic; margin: 12px 0; }
  footer { margin-top: 40px; padding-top: 12px; border-top: 1px solid #d8dee6; color: #5c6b80; font-size: 0.85rem; }
</style>
</head>
<body>
<h1>Raport Drug Explorer</h1>
<p class="meta">${meta}</p>
${correlationSection}
${tdiSection}
${emSection}
${szSection}
${offSection}
${pvSection}
<footer>Raport generat automat de Drug Explorer. Datele provin din baza de date a Agentiei Nationale Antidrog.</footer>
</body>
</html>`;
}
