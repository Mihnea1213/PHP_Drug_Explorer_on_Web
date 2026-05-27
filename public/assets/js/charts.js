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
