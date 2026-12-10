// Input budget 12 bulan (halaman Budget → Input). Mendukung tempel kolom dari Excel.
export default (rows, previous, fields) => ({
    rows,
    previous,
    fields,
    get hasPrevious() {
        return Object.values(this.previous).some((r) => Object.values(r).some((v) => v));
    },
    format(m, f) {
        const n = window.parseNumber(this.rows[m][f]);
        this.rows[m][f] = n ? window.formatNumber(n) : '';
    },
    rowMain(m) {
        return window.parseNumber(this.rows[m].room_revenue) + window.parseNumber(this.rows[m].banquet_revenue);
    },
    colTotal(f) {
        return Object.values(this.rows).reduce((sum, r) => sum + window.parseNumber(r[f]), 0);
    },
    money(v) {
        return v ? 'Rp ' + window.formatNumber(v) : '–';
    },
    copyPrevious() {
        if (!confirm('Isi semua bulan dengan budget tahun lalu? Angka yang sudah diketik akan diganti.')) return;
        for (const m in this.previous) this.rows[m] = { ...this.previous[m] };
    },
    clearAll() {
        if (!confirm('Kosongkan semua angka di layar ini? (Belum tersimpan sampai klik Simpan.)')) return;
        for (const m in this.rows) for (const f of this.fields) this.rows[m][f] = '';
    },
    // Tempel beberapa sel dari Excel: baris = bulan berikutnya, kolom = kolom berikutnya.
    paste(event, m, f) {
        const text = (event.clipboardData || window.clipboardData).getData('text');
        if (!/[\t\n]/.test(text.trim())) return;
        event.preventDefault();
        const startCol = this.fields.indexOf(f);
        text.replace(/\r/g, '').split('\n').filter((l) => l.trim() !== '').forEach((line, i) => {
            const month = m + i;
            if (month > 12) return;
            line.split('\t').forEach((cell, j) => {
                const field = this.fields[startCol + j];
                if (!field) return;
                const n = window.parseNumber(cell.split(',')[0]);
                this.rows[month][field] = n ? window.formatNumber(n) : '';
            });
        });
    },
});
