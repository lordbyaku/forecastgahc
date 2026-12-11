{{-- Tab Master Data; tab "AI Tanya Trisna" hanya untuk Admin. --}}
<nav aria-label="Jenis master data" class="mb-5 flex flex-wrap gap-1 border-b border-line">
    @foreach (collect(\App\Support\MasterRegistry::all())->map(fn ($c) => $c['title']) as $key => $title)
        <a href="{{ route('master.index', $key) }}"
           @class(['-mb-px border-b-[3px] px-3 py-3 text-sm font-bold', 'border-brand text-brand-dark' => $key === $current, 'border-transparent text-[#3d4752] hover:text-ink' => $key !== $current])
           @if ($key === $current) aria-current="page" @endif>{{ $title }}</a>
    @endforeach
    @can('manage-users')
        <a href="{{ route('settings.gemini') }}"
           @class(['-mb-px border-b-[3px] px-3 py-3 text-sm font-bold', 'border-brand text-brand-dark' => $current === 'ai-trisna', 'border-transparent text-[#3d4752] hover:text-ink' => $current !== 'ai-trisna'])
           @if ($current === 'ai-trisna') aria-current="page" @endif>AI Tanya Trisna</a>
    @endcan
</nav>
