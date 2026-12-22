@extends('layouts.inner', ['sidebar' => false])

@section('main')
    <h1 class="stg-title">Stag Party Packages{{ $dest ? ': '.$dest->name : ($type ? ': '.$type->name : '') }}</h1>
    <form method="get" action="{{ route('packages.index') }}" class="mb-6 flex flex-wrap items-end justify-center gap-3">
        <label class="text-sm">Region<select name="type" class="field-input mt-1 !w-auto" onchange="this.form.submit()"><option value="">All</option>@foreach($types as $t)<option value="{{ $t->slug }}" @selected($type?->id === $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="text-sm">Location<select name="destination" class="field-input mt-1 !w-auto" onchange="this.form.submit()"><option value="">All</option>@foreach($destinations as $d)<option value="{{ $d->slug }}" @selected($dest?->id === $d->id)>{{ $d->name }}</option>@endforeach</select></label>
        <noscript><button class="btn btn-primary btn-sm">Filter</button></noscript>
    </form>
    @if($packages->isEmpty())
        <p class="stg-copy text-center">No packages match. <a href="{{ route('packages.index') }}">Clear the filters</a> or <a href="{{ route('contact') }}">ask us for a quote</a>.</p>
    @else
        <ul class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">@foreach($packages->take(60) as $p)<li><x-stg-package :package="$p"/></li>@endforeach</ul>
        @if($packages->count() > 60)<p class="mt-6 text-center stg-copy">Showing 60 of {{ $packages->count() }} packages. Use the filters above to narrow the list.</p>@endif
    @endif
@endsection
