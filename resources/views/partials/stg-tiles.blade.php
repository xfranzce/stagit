{{-- Location / activity tiles as on stagit.ie: photo with a blue label under it. $items (models with name, slug, image), $route --}}
<ul class="grid gap-5 sm:grid-cols-2">
    @foreach($items as $it)
        <li>
            <a href="{{ route($route, $it->slug) }}" class="block">
                <div class="aspect-[288/207] overflow-hidden bg-brand-mist">@if($it->image)<x-picture :path="$it->image" :alt="$it->name" sizes="(min-width: 1024px) 380px, 46vw" class="h-full w-full object-cover"/>@endif</div>
                <h3 class="stg-tag !font-normal">{{ $it->label ?? null ?: ($suffix ?? '').$it->name.($after ?? '') }}</h3>
            </a>
        </li>
    @endforeach
</ul>
