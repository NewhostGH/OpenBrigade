// Organisation map: the departments of metropolitan France, darker the more sections they hold.
// Shapes: public/data/fr-departements.json (simplified from the open Admin Express data).
import echarts from './echarts.js';

const el = document.getElementById('deptMap');

/** Resolved rgb of a CSS colour token (canvas cannot read var()). */
function token(name) {
    const probe = document.createElement('span');
    probe.style.color = `var(${name})`;
    document.body.append(probe);
    const rgb = getComputedStyle(probe).color.match(/[\d.]+/g).map(Number);
    probe.remove();
    return rgb;
}

const mix = (a, b, t) => `rgb(${a.map((v, i) => Math.round(v + (b[i] - v) * t)).join(',')})`;

if (el) {
    const departments = JSON.parse(el.dataset.departments || '[]');
    const byCode = Object.fromEntries(departments.map((d) => [d.name, d]));
    fetch(el.dataset.shapes).then((r) => r.json()).then((geo) => {
        echarts.registerMap('fr', geo, {});
        const paper = token('--ob-sheet-bg');
        const rule = token('--ob-sheet-rule');
        const ink = token('--ob-ink');
        const text = token('--ob-sheet-text');
        const max = Math.max(1, ...departments.map((d) => d.count));
        const chart = echarts.init(el, null, { renderer: 'canvas' });
        chart.setOption({
            tooltip: {
                trigger: 'item',
                formatter: (p) => {
                    const d = byCode[p.name];
                    if (!d) return `${p.name}<br>${el.dataset.none}`;
                    return `<b>${p.name}</b> : ${d.count} ${d.count > 1 ? el.dataset.unit.split('|')[1] : el.dataset.unit.split('|')[0]}<br>${d.sections.join('<br>')}`;
                },
            },
            visualMap: {
                show: max > 1,
                min: 1,
                max,
                inRange: { color: [mix(paper, ink, 0.35), mix(paper, ink, 1)] },
                textStyle: { color: `rgb(${text.join(',')})` },
                left: 12,
                bottom: 12,
                itemHeight: 90,
                precision: 0,
            },
            series: [{
                type: 'map',
                map: 'fr',
                roam: false,
                aspectScale: 1.45,
                top: 8,
                bottom: 8,
                label: { show: false },
                itemStyle: { areaColor: mix(paper, rule, 0.55), borderColor: `rgb(${paper.join(',')})`, borderWidth: 0.6 },
                emphasis: { label: { show: false }, itemStyle: { areaColor: mix(paper, ink, 0.2), borderColor: `rgb(${ink.join(',')})`, borderWidth: 1.2 } },
                select: { disabled: true },
                data: departments.map((d) => ({ name: d.name, value: d.count })),
            }],
        });
        new ResizeObserver(() => chart.resize()).observe(el);
    });
}
