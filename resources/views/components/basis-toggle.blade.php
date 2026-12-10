{{-- Pilihan basis revenue Nett / Gross (tax & service). --}}
@props(['basis'])
@php
    use App\Support\RevenueBasis;
    $keep = collect(request()->query())->except(['basis', 'page'])->all();
@endphp
<div {{ $attributes->merge(['class' => 'inline-flex rounded-xl border border-line bg-white p-1 text-xs font-bold basis-toggle']) }} role="group" aria-label="Basis revenue">
    @foreach ([RevenueBasis::NETT => 'Nett', RevenueBasis::GROSS => 'Gross'] as $value => $label)
        <a href="{{ request()->url().'?'.http_build_query($keep + ['basis' => $value]) }}"
           title="{{ RevenueBasis::label($value) }}"
           @class(['rounded-lg px-3 py-1.5', 'bg-brand text-white' => $basis === $value, 'text-muted hover:text-ink' => $basis !== $value])
           @if ($basis === $value) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</div>
