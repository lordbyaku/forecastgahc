import './bootstrap';
import Alpine from 'alpinejs';
import bookingForm from './booking-form';
import budgetGrid from './budget-grid';
import trisna, { clearTrisnaHistory } from './trisna';

window.clearTrisnaHistory = clearTrisnaHistory;

/** Format angka ke "1.234.567". */
window.formatNumber = (value) => {
    const n = Math.round(Number(value) || 0);
    return n.toLocaleString('id-ID');
};

/** Ubah "1.234.567" → 1234567. */
window.parseNumber = (value) => Number(String(value ?? '').replace(/[^\d]/g, '')) || 0;

Alpine.store('sidebar', {
    collapsed: localStorage.getItem('sidebar-collapsed') === '1',
    mobileOpen: false,
    toggle() {
        this.collapsed = !this.collapsed;
        localStorage.setItem('sidebar-collapsed', this.collapsed ? '1' : '0');
    },
});

// Tema tampilan, disimpan di browser. Daftar yang sama dipakai skrip awal di layouts/base.
export const THEMES = [
    { id: 'glass', label: 'Glass Gradasi', swatch: 'linear-gradient(135deg,#7c3aed,#ec4899,#f97316)' },
    { id: 'glass-solid', label: 'Glass Solid', swatch: '#0f5e66' },
    { id: 'classic', label: 'Klasik', swatch: '#f4f7f7' },
];
const isGlass = () => (document.documentElement.dataset.theme || '').startsWith('glass');
const isDarkGlass = () => document.documentElement.dataset.theme === 'glass';

Alpine.store('theme', {
    list: THEMES,
    current: document.documentElement.dataset.theme || 'glass',
    get label() {
        return (THEMES.find((t) => t.id === this.current) || THEMES[0]).label;
    },
    set(id) {
        if (!THEMES.some((t) => t.id === id)) return;
        this.current = id;
        document.documentElement.dataset.theme = id;
        localStorage.setItem('theme', id);
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: id }));
    },
});

// Efek miring 3D + kilau mengikuti kursor pada kartu .tilt (hanya tema glass, mouse, tanpa reduced-motion).
const tiltAllowed = () => isGlass()
    && window.matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches;
document.addEventListener('pointermove', (e) => {
    const card = e.target.closest?.('.tilt, .tilt-soft');
    if (!card || !tiltAllowed()) return;
    const r = card.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width;
    const y = (e.clientY - r.top) / r.height;
    const max = card.classList.contains('tilt-soft') ? 2 : 7;
    card.style.setProperty('--ry', `${((x - 0.5) * max * 2).toFixed(2)}deg`);
    card.style.setProperty('--rx', `${((0.5 - y) * max * 2).toFixed(2)}deg`);
    card.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
    card.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
});
document.addEventListener('pointerout', (e) => {
    const card = e.target.closest?.('.tilt, .tilt-soft');
    if (card && !card.contains(e.relatedTarget)) {
        ['--rx', '--ry', '--mx', '--my'].forEach((p) => card.style.removeProperty(p));
    }
});

Alpine.data('bookingForm', bookingForm);
Alpine.data('budgetGrid', budgetGrid);
Alpine.data('trisna', trisna);

// Warna grafik menyesuaikan tema (glass = latar gelap).
window.chartTheme = () => {
    const glass = isGlass();
    return {
        chart: { foreColor: glass ? '#c3c8e2' : '#5b6672' },
        grid: { borderColor: glass ? 'rgba(255,255,255,.08)' : '#eef1f4' },
        tooltip: { theme: glass ? 'dark' : 'light' },
        palette: glass ? ['#2dd4bf', '#a78bfa', '#fb923c', '#f472b6', '#60a5fa', '#facc15'] : ['#0e7c74', '#7fc4bd', '#b4540a', '#6366f1', '#db2777', '#ca8a04'],
    };
};

Alpine.data('revenueChart', (series, categories) => ({
    async init() {
        // Dimuat terpisah supaya halaman lain tidak ikut berat.
        const { default: ApexCharts } = await import('apexcharts');
        const t = window.chartTheme();
        const chart = new ApexCharts(this.$el, {
            chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent', foreColor: t.chart.foreColor },
            series,
            colors: t.palette.slice(0, 3),
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
            dataLabels: { enabled: false },
            xaxis: { categories },
            yaxis: { labels: { formatter: (v) => (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' jt' } },
            tooltip: { theme: t.tooltip.theme, y: { formatter: (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID') } },
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: t.grid.borderColor },
        });
        chart.render();
        window.addEventListener('theme-changed', () => {
            const n = window.chartTheme();
            chart.updateOptions({ chart: { foreColor: n.chart.foreColor }, colors: n.palette.slice(0, 3), grid: n.grid, tooltip: n.tooltip });
        });
    },
}));

// Report by Segment: batang Room vs Banquet & donat porsi.
const rupiah = (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID');
const juta = (v) => (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
const themedChart = (el, build) => import('apexcharts').then(({ default: ApexCharts }) => {
    const chart = new ApexCharts(el, build(window.chartTheme()));
    chart.render();
    window.addEventListener('theme-changed', () => chart.updateOptions(build(window.chartTheme())));
});

Alpine.data('segmentBars', (data) => ({
    init() {
        themedChart(this.$el, (t) => ({
            chart: { type: 'bar', stacked: true, height: Math.max(220, data.labels.length * 46 + 80), toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent', foreColor: t.chart.foreColor },
            series: [{ name: 'Room', data: data.room }, { name: 'Banquet', data: data.banquet }],
            colors: [t.palette[0], t.palette[isDarkGlass() ? 3 : 2]],
            plotOptions: { bar: { horizontal: true, barHeight: '60%', borderRadius: 4 } },
            dataLabels: { enabled: false },
            xaxis: { categories: data.labels, labels: { formatter: juta } },
            tooltip: { theme: t.tooltip.theme, y: { formatter: rupiah } },
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: t.grid.borderColor },
        }));
    },
}));

Alpine.data('segmentDonut', (data) => ({
    init() {
        themedChart(this.$el, (t) => ({
            chart: { type: 'donut', height: 300, fontFamily: 'inherit', background: 'transparent', foreColor: t.chart.foreColor },
            series: data.values,
            labels: data.labels,
            colors: t.palette,
            stroke: { colors: [isGlass() ? 'rgba(255,255,255,.25)' : '#fff'] },
            dataLabels: { formatter: (v) => v.toFixed(0) + '%' },
            legend: { position: 'bottom' },
            tooltip: { theme: t.tooltip.theme, y: { formatter: rupiah } },
            plotOptions: { pie: { donut: { size: '62%', labels: { show: true, total: { show: true, label: 'Total', color: t.chart.foreColor, formatter: (w) => juta(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } },
        }));
    },
}));

window.Alpine = Alpine;
Alpine.start();
