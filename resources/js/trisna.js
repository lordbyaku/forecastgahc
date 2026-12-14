import { request } from './bootstrap';
// Widget chat "Tanya Trisna". Riwayat disimpan di sessionStorage per pengguna (hilang saat tab ditutup
// atau logout), supaya di komputer bersama pengguna lain tidak melihat percakapan sebelumnya.
export const STORE_PREFIX = 'trisna-chat:';
export const clearTrisnaHistory = () => Object.keys(sessionStorage)
    .filter((k) => k === 'trisna-chat' || k.startsWith(STORE_PREFIX))
    .forEach((k) => sessionStorage.removeItem(k));

const escapeHtml = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

// Markdown sederhana yang aman: teks di-escape dulu, baru diberi format.
export const renderMarkdown = (text) => {
    const inline = (s) => escapeHtml(s)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[\s(])_(.+?)_(?=[\s).,!?]|$)/g, '$1<em>$2</em>')
        .replace(/`([^`]+)`/g, '<code>$1</code>');

    const out = [];
    let list = null;
    const closeList = () => { if (list) { out.push(`</${list}>`); list = null; } };

    for (const raw of String(text).replace(/\r/g, '').split('\n')) {
        const line = raw.trimEnd();
        let m;
        if ((m = line.match(/^\s*[-*•]\s+(.*)$/))) {
            if (list !== 'ul') { closeList(); out.push('<ul>'); list = 'ul'; }
            out.push(`<li>${inline(m[1])}</li>`);
        } else if ((m = line.match(/^\s*\d+[.)]\s+(.*)$/))) {
            if (list !== 'ol') { closeList(); out.push('<ol>'); list = 'ol'; }
            out.push(`<li>${inline(m[1])}</li>`);
        } else if (/^\s*(---|\*\*\*)\s*$/.test(line)) {
            closeList(); out.push('<hr>');
        } else if ((m = line.match(/^\s*#{1,4}\s+(.*)$/))) {
            closeList(); out.push(`<p><strong>${inline(m[1])}</strong></p>`);
        } else if (line.startsWith('|')) {
            closeList();
            if (!/^\|[\s:|-]+\|$/.test(line)) out.push(`<p class="trisna-row">${inline(line.replace(/^\||\|$/g, '').split('|').map((c) => c.trim()).join(' · '))}</p>`);
        } else if (line.trim() === '') {
            closeList();
        } else {
            closeList(); out.push(`<p>${inline(line)}</p>`);
        }
    }
    closeList();

    return out.join('');
};

export default (endpoint, userName, userId) => ({
    storeKey: STORE_PREFIX + userId,
    open: false,
    input: '',
    loading: false,
    messages: [],
    suggestions: [
        'Bagaimana cara input booking banquet?',
        'Kenapa booking saya tidak masuk dashboard?',
        'Cara input forecast revenue room?',
        'Bagaimana input budget setahun?',
    ],

    init() {
        try { this.messages = JSON.parse(sessionStorage.getItem(this.storeKey) || '[]'); } catch { this.messages = []; }
        this.$watch('messages', (v) => sessionStorage.setItem(this.storeKey, JSON.stringify(v.slice(-30))));
    },

    greeting() {
        return `Halo ${userName}! Saya **Trisna**, asisten aplikasi Forecast Sales. Mau tanya apa tentang cara memakai aplikasi ini?`;
    },

    render(text) {
        return renderMarkdown(text);
    },

    toggle() {
        this.open = !this.open;
        if (this.open) this.$nextTick(() => { this.$refs.input?.focus(); this.scroll(); });
    },

    scroll() {
        this.$nextTick(() => { const box = this.$refs.list; if (box) box.scrollTop = box.scrollHeight; });
    },

    reset() {
        this.messages = [];
    },

    async send(text = null) {
        const message = (text ?? this.input).trim();
        if (!message || this.loading) return;

        const history = this.messages.filter((m) => !m.error).map((m) => ({ role: m.role, text: m.text })).slice(-8);
        this.messages.push({ role: 'user', text: message });
        this.input = '';
        this.loading = true;
        this.scroll();

        try {
            const data = await request(endpoint, { method: 'POST', body: { message, history } });
            this.messages.push({ role: 'model', text: data.answer, source: data.source, links: data.links || [] });
        } catch (e) {
            const status = e.status;
            const text = status === 429
                ? 'Terlalu banyak pertanyaan dalam semenit. Tunggu sebentar, lalu coba lagi.'
                : status === 419
                    ? 'Sesi habis. Muat ulang halaman, lalu coba lagi.'
                    : 'Maaf, Trisna sedang tidak bisa menjawab. Coba lagi sebentar lagi.';
            this.messages.push({ role: 'model', text, error: true });
        } finally {
            this.loading = false;
            this.scroll();
        }
    },
});
