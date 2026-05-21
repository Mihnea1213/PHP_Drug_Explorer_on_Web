import { downloadBlob } from './dom.js';

export function toCsv(rows) {
    return rows.map(row => row.map(formatField).join(',')).join('\r\n');
}

function formatField(value) {
    if (value === null || value === undefined) return '';
    const s = String(value);
    if (/[",\r\n]/.test(s)) {
        return `"${s.replace(/"/g, '""')}"`;
    }
    return s;
}

export function downloadCsv(filename, rows) {
    const csv = toCsv(rows);
    // BOM prefix so Excel detects UTF-8 correctly
    const blob = new Blob(['﻿', csv], { type: 'text/csv;charset=utf-8' });
    downloadBlob(blob, filename.endsWith('.csv') ? filename : `${filename}.csv`);
}

export function parseCsv(text) {
    const rows = [];
    let row = [];
    let field = '';
    let i = 0;
    let inQuotes = false;
    while (i < text.length) {
        const ch = text[i];
        if (inQuotes) {
            if (ch === '"') {
                if (text[i + 1] === '"') { field += '"'; i += 2; continue; }
                inQuotes = false; i++; continue;
            }
            field += ch; i++; continue;
        }
        if (ch === '"') { inQuotes = true; i++; continue; }
        if (ch === ',') { row.push(field); field = ''; i++; continue; }
        if (ch === '\r') { i++; continue; }
        if (ch === '\n') { row.push(field); rows.push(row); row = []; field = ''; i++; continue; }
        field += ch; i++;
    }
    if (field.length > 0 || row.length > 0) { row.push(field); rows.push(row); }
    return rows;
}
