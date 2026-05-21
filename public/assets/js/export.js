import { downloadBlob } from './dom.js';

export async function exportVisualization(svgNode, format, filename) {
    if (!svgNode || !(svgNode instanceof SVGElement)) {
        throw new Error('Nod SVG invalid pentru export.');
    }
    const safeName = ensureExtension(filename, format);
    const serialized = serializeSvg(svgNode);

    if (format === 'svg') {
        const blob = new Blob([serialized], { type: 'image/svg+xml;charset=utf-8' });
        downloadBlob(blob, safeName);
        return;
    }

    if (format === 'png' || format === 'webp') {
        const blob = await rasterize(serialized, svgNode, format);
        downloadBlob(blob, safeName);
        return;
    }

    throw new Error(`Format de export necunoscut: ${format}`);
}

function ensureExtension(filename, format) {
    const dot = `.${format}`;
    return filename.toLowerCase().endsWith(dot) ? filename : `${filename}${dot}`;
}

function serializeSvg(svgNode) {
    const clone = svgNode.cloneNode(true);
    if (!clone.getAttribute('xmlns')) clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    if (!clone.getAttribute('xmlns:xlink')) clone.setAttribute('xmlns:xlink', 'http://www.w3.org/1999/xlink');
    return new XMLSerializer().serializeToString(clone);
}

async function rasterize(svgString, svgNode, format) {
    const rect = svgNode.getBoundingClientRect();
    const width = rect.width || svgNode.viewBox?.baseVal?.width || 800;
    const height = rect.height || svgNode.viewBox?.baseVal?.height || 400;
    const dpr = window.devicePixelRatio || 1;

    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(width * dpr);
    canvas.height = Math.ceil(height * dpr);
    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);

    const img = new Image();
    const svgBlob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
    const url = URL.createObjectURL(svgBlob);

    try {
        await new Promise((resolve, reject) => {
            img.onload = () => resolve();
            img.onerror = () => reject(new Error('Nu pot incarca SVG-ul pentru rasterizare.'));
            img.src = url;
        });
        // Fill white so transparent SVG bg renders correctly in PNG/WebP
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(img, 0, 0, width, height);
    } finally {
        URL.revokeObjectURL(url);
    }

    const mime = format === 'png' ? 'image/png' : 'image/webp';
    const quality = format === 'webp' ? 0.95 : undefined;
    return await new Promise((resolve, reject) => {
        canvas.toBlob(
            blob => blob ? resolve(blob) : reject(new Error('Conversia canvas-ului a esuat.')),
            mime,
            quality
        );
    });
}
