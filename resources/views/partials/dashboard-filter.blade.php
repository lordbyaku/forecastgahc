{{-- Filter periode revenue + basis Nett/Gross untuk dashboard & halaman share. --}}
<form method="GET" action="{{ $action }}" class="card mb-4 flex flex-wrap items-end justify-between gap-3 p-4">
    @foreach (collect(request()->only(['from', 'to', 'basis']))->filter() as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <x-date-range :period="$period" from-name="start" to-name="end" />
    <div class="flex flex-wrap items-end gap-3">
        <button class="btn-primary">Tampilkan</button>
        <div>
            <div class="label text-xs">Basis revenue</div>
            <x-basis-toggle :basis="$basis" />
        </div>
    </div>
</form>
