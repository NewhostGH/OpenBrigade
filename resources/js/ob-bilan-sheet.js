/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

import echarts from './echarts.js';

/*
 * Bilan annuel: draws every [data-bilan-chart] (bar, hbar, line, pie) in the colours of the
 * paper theme (read from the CSS tokens, so Nuit gets its blueprint inks), and prints the sheet.
 */
const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
const palette = () => ['--ob-sheet-ink', '--ob-file-accent', '--ob-ok-ink', '--ob-brass-edge', '--ob-print-ink', '--ob-red-ink', '--ob-clip-metal', '--ob-dot-on']
    .map(css).filter(Boolean);
const FONT = '"Courier Prime", "Courier New", courier, monospace';
const charts = [];

function axisStyle(ink, rule) {
    return {
        axisLine: { lineStyle: { color: ink } },
        axisTick: { show: false },
        axisLabel: { color: ink, fontFamily: FONT, fontSize: 11 },
        splitLine: { lineStyle: { color: rule, type: 'dashed' } },
    };
}

function option(spec) {
    const colors = palette();
    const ink = css('--ob-sheet-text') || '#222';
    const rule = css('--ob-sheet-rule') || '#ccc';
    const paper = css('--ob-sheet-bg') || '#fff';
    const base = { color: colors, textStyle: { fontFamily: FONT, color: ink }, tooltip: { trigger: spec.type === 'pie' ? 'item' : 'axis', textStyle: { fontFamily: FONT, fontSize: 12 } } };
    const legend = spec.series.length > 1 ? { legend: { bottom: 0, textStyle: { color: ink, fontFamily: FONT, fontSize: 11 } } } : {};

    if (spec.type === 'pie') {
        return {
            ...base,
            legend: { bottom: 0, type: 'scroll', textStyle: { color: ink, fontFamily: FONT, fontSize: 11 } },
            series: [{
                type: 'pie',
                radius: ['38%', '66%'],
                center: ['50%', '44%'],
                data: spec.labels.map((name, i) => ({ name, value: spec.series[0].data[i] })),
                itemStyle: { borderColor: paper, borderWidth: 2 },
                label: { color: ink, fontFamily: FONT, fontSize: 11, formatter: '{c}' },
            }],
        };
    }

    const horizontal = spec.type === 'hbar';
    const category = { type: 'category', data: spec.labels, inverse: horizontal, ...axisStyle(ink, rule), splitLine: { show: false } };
    const value = { type: 'value', minInterval: 1, ...axisStyle(ink, rule), axisLine: { show: false } };
    const mirror = spec.mirror && spec.series.length === 2;
    const series = spec.series.map((s, i) => ({
        name: s.name,
        type: spec.type === 'line' ? 'line' : 'bar',
        data: mirror && i === 1 ? s.data.map((v) => -v) : s.data,
        stack: mirror ? 'pyramid' : undefined,
        barMaxWidth: 28,
        smooth: spec.type === 'line',
        symbolSize: 6,
        itemStyle: spec.type === 'line' ? undefined : { borderRadius: horizontal ? [0, 2, 2, 0] : [2, 2, 0, 0] },
        label: spec.type === 'bar' && spec.labels.length <= 8 && !mirror ? { show: true, position: 'top', color: ink, fontFamily: FONT, fontSize: 10 } : undefined,
    }));

    return {
        ...base,
        ...legend,
        grid: { top: 18, right: 14, bottom: spec.series.length > 1 ? 34 : 14, left: 8, containLabel: true },
        xAxis: horizontal ? value : category,
        yAxis: horizontal ? category : (mirror ? { ...value, axisLabel: { ...value.axisLabel, formatter: (v) => Math.abs(v) } } : value),
        series,
    };
}

function draw() {
    charts.splice(0).forEach((c) => c.dispose());
    document.querySelectorAll('[data-bilan-chart]').forEach((el) => {
        const spec = JSON.parse(el.dataset.bilanChart);
        el.style.height = (spec.type === 'hbar' ? Math.max(200, 26 * spec.labels.length + 40) : 250) + 'px';
        const chart = echarts.init(el, null, { renderer: 'canvas' });
        chart.setOption(option(spec));
        charts.push(chart);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    draw();
    window.addEventListener('resize', () => charts.forEach((c) => c.resize()));
    // Charts are canvases: redraw them as the page is laid out for the printer.
    window.addEventListener('beforeprint', () => charts.forEach((c) => c.resize()));
    new MutationObserver(draw).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
});
