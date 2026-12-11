{{-- Widget chat "Tanya Trisna" (kanan bawah). Dibuka juga lewat event window "trisna-open". --}}
<div x-data="trisna(@js(route('trisna.ask')), @js(auth()->user()->name), @js(auth()->id()))" @trisna-open.window="open = true; $nextTick(() => $refs.input?.focus())"
     @keydown.escape.window="open = false" class="trisna fixed right-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-50 sm:right-6 lg:bottom-6">

    <section x-cloak x-show="open" x-transition.origin.bottom.right
             class="trisna-panel mb-3 flex h-[min(620px,calc(100dvh-12rem))] lg:h-[min(620px,calc(100vh-7rem))] w-[min(400px,calc(100vw-2rem))] flex-col overflow-hidden rounded-3xl"
             role="dialog" aria-label="Tanya Trisna">
        <header class="trisna-head flex items-center gap-3 px-4 py-3">
            <div class="trisna-avatar flex size-10 shrink-0 items-center justify-center rounded-2xl text-white"><x-icon name="sparkle" class="size-5" /></div>
            <div class="min-w-0 flex-1">
                <div class="font-extrabold">Tanya Trisna</div>
                <div class="text-[11px] opacity-80">{{ app(\App\Services\TrisnaService::class)->enabled() ? 'Asisten AI (Gemini) · berdasarkan panduan' : 'Mode panduan · AI belum diaktifkan' }}</div>
            </div>
            <button type="button" class="rounded-lg p-1.5 text-xs font-bold opacity-80 hover:bg-white/15 hover:opacity-100" @click="reset()" x-show="messages.length" title="Mulai percakapan baru">Baru</button>
            <button type="button" class="rounded-lg p-1.5 hover:bg-white/15" @click="open = false" aria-label="Tutup Tanya Trisna"><x-icon name="x" class="size-5" /></button>
        </header>

        <div x-ref="list" class="trisna-list flex-1 space-y-3 overflow-y-auto px-4 py-4" aria-live="polite">
            <div class="trisna-msg trisna-bot" x-html="render(greeting())"></div>
            <template x-if="!messages.length">
                <div class="flex flex-wrap gap-2 pt-1">
                    <template x-for="s in suggestions" :key="s">
                        <button type="button" class="trisna-chip" @click="send(s)" x-text="s"></button>
                    </template>
                </div>
            </template>

            <template x-for="(m, i) in messages" :key="i">
                <div :class="m.role === 'user' ? 'flex justify-end' : ''">
                    <div x-show="m.role === 'user'" class="trisna-msg trisna-user" x-text="m.text"></div>
                    <div x-show="m.role !== 'user'" class="trisna-msg trisna-bot" :class="m.error && 'trisna-error'">
                        <div x-html="render(m.text)"></div>
                        <template x-if="m.links && m.links.length">
                            <div class="mt-2 flex flex-wrap gap-1.5 border-t border-black/5 pt-2">
                                <template x-for="l in m.links" :key="l.url">
                                    <a :href="l.url" class="trisna-link" x-text="'📖 ' + l.title"></a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="trisna-msg trisna-bot inline-flex items-center gap-1" aria-label="Trisna sedang mengetik">
                <span class="trisna-dot"></span><span class="trisna-dot [animation-delay:.15s]"></span><span class="trisna-dot [animation-delay:.3s]"></span>
            </div>
        </div>

        <form class="trisna-form flex items-end gap-2 p-3" @submit.prevent="send()">
            <label for="trisna-input" class="sr-only">Pertanyaan untuk Trisna</label>
            <textarea id="trisna-input" x-ref="input" x-model="input" rows="1" maxlength="1000"
                      @keydown.enter.prevent="if (!$event.shiftKey) send(); else input += '\n'"
                      class="trisna-input max-h-28 min-h-11 flex-1 resize-none rounded-2xl px-3 py-2.5 text-sm" placeholder="Tulis pertanyaan…"></textarea>
            <button class="trisna-send flex size-11 shrink-0 items-center justify-center rounded-2xl text-white disabled:opacity-50" :disabled="loading || !input.trim()" aria-label="Kirim">
                <x-icon name="send" class="size-5" />
            </button>
        </form>
        <p class="px-4 pb-2 text-[10px] opacity-60">Trisna bisa keliru. Periksa kembali angka penting di menu terkait.</p>
    </section>

    <button type="button" @click="toggle()" class="trisna-fab ml-auto flex h-14 items-center gap-2 rounded-full pr-5 pl-4 font-extrabold text-white"
            :aria-expanded="open.toString()" aria-label="Tanya Trisna">
        <x-icon x-show="!open" name="chat" class="size-6" />
        <x-icon x-cloak x-show="open" name="x" class="size-6" />
        <span class="hidden sm:inline">Tanya Trisna</span>
    </button>
</div>
