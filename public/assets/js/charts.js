import { clear } from './dom.js';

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
            .attr('stroke', '#2563eb')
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
        .attr('fill', '#2563eb')
        .append('title')
            .text(d => `${d.year}: ${d.total}`);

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

    const palette = ['#2563eb', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#0ea5e9'];
    const color = d3.scaleOrdinal().domain(categories).range(palette);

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
            .text(d => `${d.data.year} · ${d.key}: ${d[1] - d[0]}`);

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

    const palette = ['#2563eb', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6'];
    const color = d3.scaleOrdinal().domain(slices.map(s => s.type)).range(palette);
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
            .text(d => `${d.data.type}: ${d.data.total} (${((d.data.total / grandTotal) * 100).toFixed(1)}%)`);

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
        .text(grandTotal.toLocaleString('ro-RO'));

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
