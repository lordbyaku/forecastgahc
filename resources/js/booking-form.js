import { request } from './bootstrap';
/**
 * Komponen Alpine untuk form input booking: baris akomodasi & banquet dinamis,
 * hitung revenue otomatis, dan cek bentrok ruang secara langsung.
 */
export default (initial) => ({
    rooms: initial.rooms,
    events: initial.events,
    packages: initial.packages,
    checkUrl: initial.checkUrl,
    bookingId: initial.bookingId,
    conflicts: {},

    init() {
        this.events.forEach((_, i) => this.checkConflicts(i));
    },

    addRoom() {
        this.rooms.push({ room_type_id: '', check_in: '', check_out: '', rooms: 1, rate: '' });
    },
    removeRoom(i) {
        this.rooms.splice(i, 1);
    },
    addEvent() {
        this.events.push({
            event_date: '', start_time: '08:00', end_time: '12:00', function_type_id: '', meeting_package_id: '',
            setup_style_id: '', pax: 0, package_rate: '', meal_lunch: false, meal_dinner: false, meal_coffee_break: false,
            meeting_room_ids: [], notes: '',
        });
    },
    removeEvent(i) {
        this.events.splice(i, 1);
        this.conflicts = {};
        this.events.forEach((_, j) => this.checkConflicts(j));
    },

    nights(row) {
        if (!row.check_in || !row.check_out) return 0;
        const d = (new Date(row.check_out) - new Date(row.check_in)) / 86400000;
        return d > 0 ? d : 0;
    },
    roomRevenue(row) {
        return this.nights(row) * (Number(row.rooms) || 0) * window.parseNumber(row.rate);
    },
    eventRevenue(ev) {
        return (Number(ev.pax) || 0) * window.parseNumber(ev.package_rate);
    },
    totalRoom() {
        return this.rooms.reduce((s, r) => s + this.roomRevenue(r), 0);
    },
    totalEvent() {
        return this.events.reduce((s, e) => s + this.eventRevenue(e), 0);
    },
    fmt(v) {
        return 'Rp ' + window.formatNumber(v);
    },
    formatRate(obj, key) {
        const n = window.parseNumber(obj[key]);
        obj[key] = n ? window.formatNumber(n) : '';
    },

    applyPackage(ev) {
        const pkg = this.packages.find((p) => String(p.id) === String(ev.meeting_package_id));
        if (pkg && pkg.price && !window.parseNumber(ev.package_rate)) {
            ev.package_rate = window.formatNumber(pkg.price);
        }
    },

    toggleRoom(ev, id, i) {
        const idx = ev.meeting_room_ids.indexOf(id);
        idx === -1 ? ev.meeting_room_ids.push(id) : ev.meeting_room_ids.splice(idx, 1);
        this.checkConflicts(i);
    },

    async checkConflicts(i) {
        const ev = this.events[i];
        if (!ev || !ev.event_date || !ev.start_time || !ev.end_time || !ev.meeting_room_ids.length) {
            this.conflicts[i] = [];
            return;
        }
        const params = new URLSearchParams({ date: ev.event_date, start: ev.start_time.slice(0, 5), end: ev.end_time.slice(0, 5) });
        ev.meeting_room_ids.forEach((id) => params.append('rooms[]', id));
        if (this.bookingId) params.append('except', this.bookingId);
        try {
            const data = await request(this.checkUrl + '?' + params.toString());
            this.conflicts[i] = data.conflicts;
        } catch {
            this.conflicts[i] = [];
        }
    },
});
