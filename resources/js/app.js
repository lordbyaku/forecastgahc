import './bootstrap';
import Alpine from 'alpinejs';
import bookingForm from './booking-form';
import budgetGrid from './budget-grid';
import trisna from './trisna';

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

// Tema tampilan: 'glass' (3D Glass Card) atau 'classic'. Disimpan di browser.
Alpine.store('theme', {
    current: document.documentElement.dataset.theme || 'glass',
    toggle() {
        this.current = this.current === 'glass' ? 'classic' : 'glass';
        document.documentElement.dataset.theme = this.current;
        localStorage.setItem('theme', this.current);
    },
});

// Efek miring 3D + kilau mengikuti kursor pada kartu .tilt (hanya tema glass, mouse, tanpa reduced-motion).
const tiltAllowed = () => document.documentElement.dataset.theme === 'glass'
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

Alpine.data('revenueChart', (series, categories) => ({
    async init() {
        // Dimuat terpisah supaya halaman lain tidak ikut berat.
        const { default: ApexCharts } = await import('apexcharts');
        const chart = new ApexCharts(this.$el, {
            chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
            series,
            colors: ['#0e7c74', '#7fc4bd', '#b4540a'],
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
            dataLabels: { enabled: false },
            xaxis: { categories },
            yaxis: { labels: { formatter: (v) => (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' jt' } },
            tooltip: { y: { formatter: (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID') } },
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: '#eef1f4' },
        });
        chart.render();
    },
}));

window.Alpine = Alpine;
Alpine.start();
