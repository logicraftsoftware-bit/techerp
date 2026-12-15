<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-xs font-semibold uppercase tracking-[.2em] text-blue-600">Master Data</p><h2 class="mt-2 text-3xl font-bold text-slate-900">{{ $heading }}</h2><p class="mt-1 text-sm text-slate-500">{{ $description }}</p></div><div class="flex gap-3">{!! $actions ?? '' !!}<a href="{{ $create }}" class="btn-primary">+ Add {{ $singular }}</a></div></div>
@if(isset($cities, $states))
<form method="get" class="card mb-5 grid gap-3 p-4" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr))">
    <input class="form-input" name="search" value="{{ request('search') }}" placeholder="Search customers...">
    <select class="form-input" name="city" aria-label="City">
        <option value="">All cities</option>
        @foreach($cities as $value)
            <option value="{{ $value }}" @selected(request('city') === $value)>{{ $value }}</option>
        @endforeach
    </select>
    <select class="form-input" name="state" aria-label="State">
        <option value="">All states</option>
        @foreach($states as $value)
            <option value="{{ $value }}" @selected(request('state') === $value)>{{ $value }}</option>
        @endforeach
    </select>
    @include('shared.list-actions')
</form>
@else
<form class="card mb-5 flex gap-3 p-4"><input class="form-input max-w-md" name="search" value="{{ request('search') }}" placeholder="Search {{ strtolower($heading) }}..."><button class="btn-secondary">Search</button>@if(request('search'))<a href="{{ url()->current() }}" class="btn-secondary">Clear</a>@endif</form>
@endif
