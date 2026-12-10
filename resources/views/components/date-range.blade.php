{{-- Filter tanggal "dari s/d sampai" + pilihan cepat. Diletakkan di dalam <form method="GET">. --}}
@props(['period', 'fromName' => 'from', 'toName' => 'to', 'presets' => true, 'auto' => false])
@php
    $keep = collect(request()->query())->except([$fromName, $toName, 'page', 'period'])->all();
    $id = 'dr'.substr(md5($fromName), 0, 5);
@endphp
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-2']) }}>
    <div>
        <label class="label text-xs" for="{{ $id }}-from">Dari tanggal</label>
        <input class="input" type="date" id="{{ $id }}-from" name="{{ $fromName }}" value="{{ $period->from->toDateString() }}" required
               @if ($auto) onchange="this.form.requestSubmit()" @endif>
    </div>
    <div>
        <label class="label text-xs" for="{{ $id }}-to">Sampai tanggal</label>
        <input class="input" type="date" id="{{ $id }}-to" name="{{ $toName }}" value="{{ $period->to->toDateString() }}" required
               @if ($auto) onchange="this.form.requestSubmit()" @endif>
    </div>
    @if ($presets)
        <div class="flex flex-wrap gap-1.5 pb-1" role="group" aria-label="Pilihan cepat periode">
            @foreach (\App\Support\Period::presets() as $label => $preset)
                @php $active = $preset->equals($period); @endphp
                <a href="{{ request()->url().'?'.http_build_query($keep + $preset->query($fromName, $toName)) }}"
                   @class(['rounded-full px-3 py-1.5 text-xs font-bold transition', 'bg-brand text-white' => $active, 'border border-line bg-white text-muted hover:text-ink' => ! $active])
                   @if ($active) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    @endif
</div>
