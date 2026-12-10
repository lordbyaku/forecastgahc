import './bootstrap';
import Alpine from 'alpinejs';
import bookingForm from './booking-form';
import budgetGrid from './budget-grid';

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

Alpine.data('bookingForm', bookingForm);
Alpine.data('budgetGrid', budgetGrid);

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
