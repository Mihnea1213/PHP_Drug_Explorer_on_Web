import { clear } from './dom.js';

// Wong palette — widely cited as deuteranopia/protanopia/tritanopia safe.
const CB_PALETTE = ['#0072B2', '#E69F00', '#009E73', '#D55E00', '#CC79A7', '#56B4E9', '#F0E442'];

const NUMBER_FMT = new Intl.NumberFormat('ro-RO');
const fmt = n => NUMBER_FMT.format(Number(n) || 0);

export function renderTdiChart(container, rows, options = {}) {
    const width = options.width ?? 880;
    const height = options.height ?? 420;
    const margin = { top: 30, right: 30, bottom: 50, left: 70 };
    const innerW = width - margin.left - margin.right;
    const innerH = height - margin.top - margin.bottom;

    // Rows are multi-criterial: per year we receive a Total bucket plus age/sex/regimen breakdowns
    // that share the same year. Aggregating everything would double-count.
    const totals = rows.filter(r =>
        r.category_age === 'Total' &&
        (r.treatment_type === 'Total' || r.treatment_type == null)
    );
    const byYear = d3.rollup(
        totals,
        v => d3.sum(v, d => Number(d.total_admissions) || 0),
        d => Number(d.year)
    );
    const series = Array.from(byYear, ([year, total]) => ({ year, total }))
        .filter(d => Number.isFinite(d.year))
        .sort((a, b) => a.year - b.year);

    clear(container);

    const svg = d3.create('svg')
        .attr('viewBox', `0 0 ${width} ${height}`)
        .attr('width', '100%')
        .attr('height', height)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('xmlns', 'http://www.w3.org/2000/svg')
        .attr('role', 'img')
        .attr('aria-label', 'Grafic admiteri la tratament pe an');

    svg.append('rect')
        .attr('width', width).attr('height', height)
        .attr('fill', '#ffffff');

    if (series.length === 0) {
        svg.append('text')
            .attr('x', width / 2).attr('y', height / 2)
            .attr('text-anchor', 'middle')
            .attr('fill', '#555')
            .style('font-family', 'system-ui, sans-serif')
            .text('Nu exista date pentru filtrele selectate.');
        const node = svg.node();
        container.appendChild(node);
        return node;
    }

    const g = svg.append('g').attr('transform', `translate(${margin.left},${margin.top})`);

    const xDomain = d3.extent(series, d => d.year);
    const x = (xDomain[0] === xDomain[1])
        ? d3.scalePoint().domain([xDomain[0]]).range([0, innerW]).padding(0.5)
        : d3.scaleLinear().domain(xDomain).range([0, innerW]);

    const y = d3.scaleLinear()
        .domain([0, d3.max(series, d => d.total) || 1])
        .nice()
        .range([innerH, 0]);

    const xAxis = (x.ticks)
        ? d3.axisBottom(x).ticks(Math.min(series.length, 10)).tickFormat(d3.format('d'))
        : d3.axisBottom(x);

    g.append('g')
        .attr('transform', `translate(0,${innerH})`)
        .call(xAxis)
        .selectAll('text').style('font-family', 'system-ui, sans-serif');

    g.append('g')
        .call(d3.axisLeft(y))
        .selectAll('text').style('font-family', 'system-ui, sans-serif');

    g.append('text')
        .attr('x', innerW / 2).attr('y', innerH + 40)
        .attr('text-anchor', 'middle')
        .attr('fill', '#333')
        .style('font-family', 'system-ui, sans-serif')
        .text('An');

    g.append('text')
        .attr('transform', 'rotate(-90)')
        .attr('x', -innerH / 2).attr('y', -52)
        .attr('text-anchor', 'middle')
        .attr('fill', '#333')
        .style('font-family', 'system-ui, sans-serif')
        .text('Admiteri la tratament');

    if (series.length >= 2) {
        const line = d3.line().x(d => x(d.year)).y(d => y(d.total));
        g.append('path')
            .datum(series)
            .attr('fill', 'none')
            .attr('stroke', '#0072B2')
            .attr('stroke-width', 2.5)
            .attr('d', line);
    }

    g.selectAll('circle.point')
        .data(series)
        .enter().append('circle')
        .attr('class', 'point')
        .attr('cx', d => x(d.year))
        .attr('cy', d => y(d.total))
        .attr('r', 5)
        .attr('fill', '#0072B2')
        .append('title')
            .text(d => `${d.year}: ${fmt(d.total)}`);

    const node = svg.node();
    container.appendChild(node);
    return node;
}

export function renderEmergenciesStackedBar(container, rows, options = {}) {
    const width = options.width ?? 880;
    const height = options.height ?? 420;
    const margin = { top: 30, right: 140, bottom: 60, left: 70 };
    const innerW = width - margin.left - margin.right;
    const innerH = height - margin.top - margin.bottom;

    // Drop the Total rows or we'd render a "Total" stack alongside the breakdowns
    // and visually double-count the same cases.
    const breakdown = rows.filter(r => r.category_age && r.category_age !== 'Total');

    const years = Array.from(new Set(breakdown.map(d => Number(d.year))))
        .filter(Number.isFinite)
        .sort((a, b) => a - b);
    const categories = Array.from(new Set(breakdown.map(d => d.category_age)));

    const byYear = new Map(years.map(y => {
        const obj = { year: y };
        for (const c of categories) obj[c] = 0;
        return [y, obj];
    }));
    for (const row of breakdown) {
        const bucket = byYear.get(Number(row.year));
        if (!bucket) continue;
        bucket[row.category_age] += Number(row.total_cases) || 0;
    }
    const data = Array.from(byYear.values());

    clear(container);

    const svg = d3.create('svg')
        .attr('viewBox', `0 0 ${width} ${height}`)
        .attr('width', '100%')
        .attr('height', height)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('xmlns', 'http://www.w3.org/2000/svg')
        .attr('role', 'img')
        .attr('aria-label', 'Grafic urgente medicale pe an si categorie de varsta');

    svg.append('rect').attr('width', width).attr('height', height).attr('fill', '#ffffff');

    if (data.length === 0 || categories.length === 0) {
        svg.append('text')
            .attr('x', width / 2).attr('y', height / 2)
            .attr('text-anchor', 'middle').attr('fill', '#555')
            .style('font-family', 'system-ui, sans-serif')
            .text('Nu exista date pentru filtrele selectate.');
        const node = svg.node();
        container.appendChild(node);
        return node;
    }

    const g = svg.append('g').attr('transform', `translate(${margin.left},${margin.top})`);

    const x = d3.scaleBand().domain(years).range([0, innerW]).padding(0.2);
    const stacked = d3.stack().keys(categories)(data);
    const yMax = d3.max(stacked, layer => d3.max(layer, d => d[1])) || 1;
    const y = d3.scaleLinear().domain([0, yMax]).nice().range([innerH, 0]);

    const color = d3.scaleOrdinal().domain(categories).range(CB_PALETTE);

    g.append('g')
        .attr('transform', `translate(0,${innerH})`)
        .call(d3.axisBottom(x).tickFormat(d3.format('d')))
        .selectAll('text').style('font-family', 'system-ui, sans-serif');

    g.append('g')
        .call(d3.axisLeft(y))
        .selectAll('text').style('font-family', 'system-ui, sans-serif');

    g.append('text')
        .attr('x', innerW / 2).attr('y', innerH + 45)
        .attr('text-anchor', 'middle').attr('fill', '#333')
        .style('font-family', 'system-ui, sans-serif')
        .text('An');

    g.append('text')
        .attr('transform', 'rotate(-90)')
        .attr('x', -innerH / 2).attr('y', -52)
        .attr('text-anchor', 'middle').attr('fill', '#333')
        .style('font-family', 'system-ui, sans-serif')
        .text('Cazuri urgente medicale');

    g.selectAll('g.layer')
        .data(stacked)
        .enter().append('g')
        .attr('class', 'layer')
        .attr('fill', layer => color(layer.key))
        .selectAll('rect')
        .data(layer => layer.map(d => ({ ...d, key: layer.key })))
        .enter().append('rect')
        .attr('x', d => x(d.data.year))
        .attr('y', d => y(d[1]))
        .attr('height', d => Math.max(0, y(d[0]) - y(d[1])))
        .attr('width', x.bandwidth())
        .append('title')
            .text(d => `${d.data.year} · ${d.key}: ${fmt(d[1] - d[0])}`);

    const legend = svg.append('g')
        .attr('transform', `translate(${width - margin.right + 12}, ${margin.top})`)
        .style('font-family', 'system-ui, sans-serif')
        .style('font-size', '12px');
    categories.forEach((cat, i) => {
        const row = legend.append('g').attr('transform', `translate(0, ${i * 20})`);
        row.append('rect').attr('width', 12).attr('height', 12).attr('fill', color(cat));
        row.append('text').attr('x', 18).attr('y', 10).attr('fill', '#333').text(cat);
    });

    const node = svg.node();
    container.appendChild(node);
    return node;
}

export function renderPreventionDonut(container, rows, options = {}) {
    const width = options.width ?? 880;
    const height = options.height ?? 420;
    const radius = Math.min(width - 280, height) / 2 - 20;
    const innerRadius = radius * 0.55;

    const byType = d3.rollup(
        rows,
        v => d3.sum(v, d => Number(d.total_participants) || 0),
        d => d.type || 'Necategorisit'
    );
    const slices = Array.from(byType, ([type, total]) => ({ type, total }))
        .filter(d => d.total > 0)
        .sort((a, b) => b.total - a.total);
    const grandTotal = d3.sum(slices, d => d.total);

    clear(container);

    const svg = d3.create('svg')
        .attr('viewBox', `0 0 ${width} ${height}`)
        .attr('width', '100%')
        .attr('height', height)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('xmlns', 'http://www.w3.org/2000/svg')
        .attr('role', 'img')
        .attr('aria-label', 'Distributia participantilor la campanii de prevenire dupa tip');

    svg.append('rect').attr('width', width).attr('height', height).attr('fill', '#ffffff');

    if (slices.length === 0) {
        svg.append('text')
            .attr('x', width / 2).attr('y', height / 2)
            .attr('text-anchor', 'middle').attr('fill', '#555')
            .style('font-family', 'system-ui, sans-serif')
            .text('Nu exista date pentru filtrele selectate.');
        const node = svg.node();
        container.appendChild(node);
        return node;
    }

    const color = d3.scaleOrdinal().domain(slices.map(s => s.type)).range(CB_PALETTE);
    const pie = d3.pie().value(d => d.total).sort(null);
    const arc = d3.arc().innerRadius(innerRadius).outerRadius(radius);

    const center = svg.append('g')
        .attr('transform', `translate(${(width - 240) / 2}, ${height / 2})`);

    center.selectAll('path')
        .data(pie(slices))
        .enter().append('path')
        .attr('d', arc)
        .attr('fill', d => color(d.data.type))
        .attr('stroke', '#ffffff')
        .attr('stroke-width', 2)
        .append('title')
            .text(d => `${d.data.type}: ${fmt(d.data.total)} (${((d.data.total / grandTotal) * 100).toFixed(1)}%)`);

    center.append('text')
        .attr('text-anchor', 'middle')
        .attr('dy', '-0.2em')
        .style('font-family', 'system-ui, sans-serif')
        .style('font-size', '13px')
        .attr('fill', '#5c6b80')
        .text('Total participanti');
    center.append('text')
        .attr('text-anchor', 'middle')
        .attr('dy', '1em')
        .style('font-family', 'system-ui, sans-serif')
        .style('font-size', '20px')
        .style('font-weight', '600')
        .attr('fill', '#1a2332')
        .text(fmt(grandTotal));

    const legend = svg.append('g')
        .attr('transform', `translate(${width - 220}, ${(height - slices.length * 22) / 2})`)
        .style('font-family', 'system-ui, sans-serif')
        .style('font-size', '12px');
    slices.forEach((slice, i) => {
        const pct = ((slice.total / grandTotal) * 100).toFixed(1);
        const row = legend.append('g').attr('transform', `translate(0, ${i * 22})`);
        row.append('rect').attr('width', 14).attr('height', 14).attr('fill', color(slice.type));
        row.append('text').attr('x', 20).attr('y', 11).attr('fill', '#333')
            .text(`${slice.type} — ${pct}%`);
    });

    const node = svg.node();
    container.appendChild(node);
    return node;
}

const CORRELATION_SERIES = [
    { key: 'tdi', label: 'Admiteri TDI', color: '#0072B2', drugFilterable: true },
    { key: 'emergencies', label: 'Urgente medicale', color: '#D55E00', drugFilterable: true },
    { key: 'seizures', label: 'Confiscari', color: '#009E73', drugFilterable: true },
    { key: 'offences', label: 'Infractiuni', color: '#E69F00', drugFilterable: false },
    { key: 'prevention', label: 'Participanti prevenire', color: '#CC79A7', drugFilterable: false },
];

function aggregateSeries(stats) {
    const sumByYear = (rows, valueKey, predicate = () => true) => {
        const map = new Map();
        for (const row of rows) {
            if (!predicate(row)) continue;
            const year = Number(row.year);
            if (!Number.isFinite(year)) continue;
            map.set(year, (map.get(year) || 0) + (Number(row[valueKey]) || 0));
        }
        return Array.from(map, ([year, value]) => ({ year, value }))
            .sort((a, b) => a.year - b.year);
    };

    return {
        tdi: sumByYear(stats.consumption_tdi || [], 'total_admissions',
            r => r.category_age === 'Total' && (r.treatment_type === 'Total' || r.treatment_type == null)),
        emergencies: sumByYear(stats.medical_emergencies || [], 'total_cases',
            r => r.category_age === 'Total'),
        seizures: sumByYear(stats.seizures || [], 'total'),
        offences: sumByYear(stats.offences || [], 'total'),
        prevention: sumByYear(stats.prevention || [], 'total_participants'),
    };
}

export function renderCorrelationChart(container, stats, options = {}) {
    const width = options.width ?? 880;
    const height = options.height ?? 460;
    const margin = { top: 30, right: 200, bottom: 60, left: 70 };
    const innerW = width - margin.left - margin.right;
    const innerH = height - margin.top - margin.bottom;
    const visibleKeys = new Set(options.visibleKeys ?? CORRELATION_SERIES.map(s => s.key));
    const drugSelected = !!options.drugSelected;

    const aggregated = aggregateSeries(stats);
    const series = CORRELATION_SERIES
        .filter(s => visibleKeys.has(s.key))
        .map(s => {
            const points = aggregated[s.key];
            const peak = d3.max(points, p => p.value) || 0;
            return {
                ...s,
                points: points.map(p => ({
                    year: p.year,
                    value: p.value,
                    normalized: peak > 0 ? (p.value / peak) * 100 : 0,
                })),
                peak,
            };
        })
        .filter(s => s.points.length > 0);

    clear(container);

    const svg = d3.create('svg')
        .attr('viewBox', `0 0 ${width} ${height}`)
        .attr('width', '100%')
        .attr('height', height)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('xmlns', 'http://www.w3.org/2000/svg')
        .attr('role', 'img')
        .attr('aria-label', 'Grafic corelatii multi-criteriale normalizate');

    svg.append('rect').attr('width', width).attr('height', height).attr('fill', '#ffffff');

    if (series.length === 0) {
        svg.append('text')
            .attr('x', width / 2).attr('y', height / 2)
            .attr('text-anchor', 'middle').attr('fill', '#555')
            .style('font-family', 'system-ui, sans-serif')
            .text('Selecteaza cel putin o serie cu date pentru a vizualiza corelatii.');
        const node = svg.node();
        container.appendChild(node);
        return node;
    }

    const allYears = Array.from(new Set(series.flatMap(s => s.points.map(p => p.year))))
        .sort((a, b) => a - b);

    const g = svg.append('g').attr('transform', `translate(${margin.left},${margin.top})`);

    const xDomain = d3.extent(allYears);
    const x = (xDomain[0] === xDomain[1])
        ? d3.scalePoint().domain([xDomain[0]]).range([0, innerW]).padding(0.5)
        : d3.scaleLinear().domain(xDomain).range([0, innerW]);
    const y = d3.scaleLinear().domain([0, 100]).range([innerH, 0]);

    const xAxis = (x.ticks)
        ? d3.axisBottom(x).ticks(Math.min(allYears.length, 10)).tickFormat(d3.format('d'))
        : d3.axisBottom(x);

    g.append('g')
        .attr('transform', `translate(0,${innerH})`)
        .call(xAxis)
        .selectAll('text').style('font-family', 'system-ui, sans-serif');

    g.append('g')
        .call(d3.axisLeft(y).tickFormat(d => `${d}%`))
        .selectAll('text').style('font-family', 'system-ui, sans-serif');

    g.append('text')
        .attr('x', innerW / 2).attr('y', innerH + 45)
        .attr('text-anchor', 'middle').attr('fill', '#333')
        .style('font-family', 'system-ui, sans-serif')
        .text('An');

    g.append('text')
        .attr('transform', 'rotate(-90)')
        .attr('x', -innerH / 2).attr('y', -52)
        .attr('text-anchor', 'middle').attr('fill', '#333')
        .style('font-family', 'system-ui, sans-serif')
        .text('% din varful seriei');

    const line = d3.line()
        .x(d => x(d.year))
        .y(d => y(d.normalized));

    for (const s of series) {
        if (s.points.length >= 2) {
            g.append('path')
                .datum(s.points)
                .attr('fill', 'none')
                .attr('stroke', s.color)
                .attr('stroke-width', 2)
                .attr('d', line);
        }
        g.selectAll(`circle.s-${s.key}`)
            .data(s.points)
            .enter().append('circle')
            .attr('class', `s-${s.key}`)
            .attr('cx', d => x(d.year))
            .attr('cy', d => y(d.normalized))
            .attr('r', 4)
            .attr('fill', s.color)
            .append('title')
                .text(d => `${s.label} · ${d.year}: ${fmt(d.value)} (${d.normalized.toFixed(1)}% din varf ${fmt(s.peak)})`);
    }

    const legend = svg.append('g')
        .attr('transform', `translate(${width - margin.right + 12}, ${margin.top})`)
        .style('font-family', 'system-ui, sans-serif')
        .style('font-size', '12px');
    series.forEach((s, i) => {
        const dimmed = drugSelected && !s.drugFilterable;
        const row = legend.append('g').attr('transform', `translate(0, ${i * 22})`);
        row.append('line')
            .attr('x1', 0).attr('x2', 18)
            .attr('y1', 7).attr('y2', 7)
            .attr('stroke', s.color).attr('stroke-width', 2)
            .attr('opacity', dimmed ? 0.5 : 1);
        row.append('circle').attr('cx', 9).attr('cy', 7).attr('r', 3)
            .attr('fill', s.color)
            .attr('opacity', dimmed ? 0.5 : 1);
        const label = row.append('text').attr('x', 24).attr('y', 11).attr('fill', dimmed ? '#888' : '#333')
            .text(s.label + (dimmed ? ' *' : ''));
        if (dimmed) {
            label.style('text-decoration', 'line-through');
        }
    });
    if (drugSelected && series.some(s => !s.drugFilterable)) {
        svg.append('text')
            .attr('x', width - margin.right + 12)
            .attr('y', height - 16)
            .style('font-family', 'system-ui, sans-serif')
            .style('font-size', '11px')
            .attr('fill', '#5c6b80')
            .text('* nu se filtreaza dupa drog');
    }

    const node = svg.node();
    container.appendChild(node);
    return node;
}

export { CORRELATION_SERIES };
