@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">Stag party ideas, tips &amp; news</h1>
    <div class="space-y-8">
        @foreach($posts as $p)
            <article class="grid gap-4 sm:grid-cols-[14rem_1fr]">
                <a href="{{ route('blog.show', $p->slug) }}" class="block aspect-[3/2] overflow-hidden bg-brand-mist">@if($p->image)<x-picture :path="$p->image" :alt="$p->title" sizes="224px" class="h-full w-full object-cover"/>@endif</a>
                <div>
                    <p class="text-xs text-ink-soft">{{ $p->published_at->format('M d, Y') }}@if($p->category) &middot; {{ $p->category }}@endif</p>
                    <h2 class="!text-[1.3rem] !font-normal !normal-case"><a href="{{ route('blog.show', $p->slug) }}">{{ $p->title }}</a></h2>
                    <p class="stg-copy">{{ \Illuminate\Support\Str::limit($p->excerpt, 200) }}</p>
                    <a class="text-sm uppercase text-brand-blue-dark hover:underline" href="{{ route('blog.show', $p->slug) }}">Read more</a>
                </div>
            </article>
        @endforeach
    </div>
    <nav class="mt-8 flex flex-wrap justify-center gap-1 text-sm" aria-label="Pages">{{ $posts->links('pagination::simple-tailwind') }}</nav>
@endsection
