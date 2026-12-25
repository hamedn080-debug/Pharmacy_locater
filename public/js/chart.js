'use strict';

/**
 * A small line chart drawn with SVG, no library.
 * series: [{key, label, color}], rows: [{day: '2026-12-25', [key]: number}]
 * width: about the width of the card, so that the text keeps its size.
 * The pointer or the arrow keys show the numbers of one day; the table below has all of them.
 */
function lineChart({ title, rows, series, width: W = 640 }) {
    const NS = 'http://www.w3.org/2000/svg';
    const H = 230, L = 34, R = 26, T = 14, B = 28;
    const make = (tag, attributes, ...children) => {
        const node = document.createElementNS(NS, tag);
        for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value);
        node.append(...children);
        return node;
    };
    const top = niceTop(Math.max(4, ...rows.flatMap((r) => series.map((s) => r[s.key]))));
    const x = (i) => L + (i * (W - L - R)) / (rows.length - 1);
    const y = (n) => H - B - (n * (H - T - B)) / top;
    const short = (day) => `${Number(day.slice(8))}/${Number(day.slice(5, 7))}`;

    const svg = make('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': title, tabindex: 0, direction: 'ltr' });
    for (let k = 0; k <= 4; k++) {
        const n = (top / 4) * k;
        svg.append(make('line', { x1: L, x2: W - R, y1: y(n), y2: y(n), class: 'grid' }), make('text', { x: L - 8, y: y(n) + 4, 'text-anchor': 'end' }, String(n)));
    }
    rows.forEach((r, i) => {
        if ((rows.length - 1 - i) % 3 === 0) svg.append(make('text', { x: x(i), y: H - 8, 'text-anchor': 'middle' }, short(r.day)));
    });
    for (const s of series) {
        const points = rows.map((r, i) => `${x(i)},${y(r[s.key])}`);
        svg.append(
            make('path', { d: `M${x(0)},${y(0)}L${points.join('L')}L${x(rows.length - 1)},${y(0)}Z`, fill: s.color, opacity: 0.1 }),
            make('path', { d: 'M' + points.join('L'), fill: 'none', stroke: s.color, 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }),
        );
    }
    const cross = make('line', { y1: T, y2: H - B, class: 'cross' });
    const dots = series.map((s) => make('circle', { r: 5, fill: s.color, class: 'dot' }));
    const marks = make('g', { visibility: 'hidden' }, cross, ...dots);
    svg.append(marks);

    const tip = el('.tip', { hidden: true });
    const plot = el('.plot', {}, svg, tip);
    let at = rows.length - 1;
    const show = (i) => {
        at = Math.min(rows.length - 1, Math.max(0, i));
        marks.setAttribute('visibility', 'visible');
        cross.setAttribute('x1', x(at));
        cross.setAttribute('x2', x(at));
        series.forEach((s, k) => { dots[k].setAttribute('cx', x(at)); dots[k].setAttribute('cy', y(rows[at][s.key])); });
        tip.replaceChildren(el('small', {}, short(rows[at].day)), ...series.map((s) => el('p', {}, el('i', { style: 'background:' + s.color }), el('b', {}, rows[at][s.key]), ' ', s.label)));
        tip.hidden = false;
        tip.style.left = Math.min(82, Math.max(18, (x(at) / W) * 100)) + '%';
    };
    const hide = () => { marks.setAttribute('visibility', 'hidden'); tip.hidden = true; };
    svg.addEventListener('pointermove', (event) => {
        const box = svg.getBoundingClientRect();
        show(Math.round((((event.clientX - box.left) / box.width) * W - L) / ((W - L - R) / (rows.length - 1))));
    });
    svg.addEventListener('pointerleave', hide);
    svg.addEventListener('focus', () => show(at));
    svg.addEventListener('blur', hide);
    svg.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') show(at - 1);
        if (event.key === 'ArrowRight') show(at + 1);
    });

    return el('section.card.chart', {},
        el('.bar', {}, el('h2', {}, title), series.length > 1 && el('.legend', {}, series.map((s) => el('span', {}, el('i', { style: 'background:' + s.color }), s.label)))),
        plot,
        el('details', {}, el('summary', {}, t('as_table')), table([t('day'), ...series.map((s) => s.label)], rows.map((r) => [short(r.day), ...series.map((s) => r[s.key])]).reverse())));
}

/** The top of the axis: 4, 8, 12, 20, 40 ... so that a quarter of it is a whole number. */
function niceTop(n) {
    for (let unit = 1; ; unit *= 10) {
        for (const step of [1, 2, 3, 5]) if (4 * step * unit >= n) return 4 * step * unit;
    }
}
