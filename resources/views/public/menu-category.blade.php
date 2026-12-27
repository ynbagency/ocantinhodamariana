{{-- One carta section: title with icon and rule, item lines with price, optional "inclui" note.
     With a slug, the title links to the category page and each dish to its own page.
     Optional $hint: how to order this section. --}}
@php $slug=$category->slug; @endphp
<section class="carta-section" id="{{ $slug ?? 'categoria-'.$category->id }}">
@if(empty($hideHead))<header class="carta-head"><h2>@if($slug)<a class="carta-head-link" href="{{ route('public.category',$slug) }}">{{ $category->name }}</a>@else{{ $category->name }}@endif</h2>@if($category->icon)<img src="/assets/{{ $category->icon }}.svg" alt="" width="36" height="36">@endif</header>@endif
@if(!empty($hint))<p class="carta-hint">{{ $hint }}</p>@endif
<ul class="carta-list">
@foreach(isset($limit)?$category->items->take($limit):$category->items as $item)
<li class="carta-item" data-name="{{ $item->name }}"@if($item->price_cents!==null) data-price="{{ $item->price_cents }}" data-unit="{{ $item->unit }}"@endif>
@if($item->media)<img class="carta-photo" src="{{ $item->media->publicUrl('web') }}" alt="{{ $item->media->alt_text ?: $item->name }}" loading="lazy">@endif
<div class="carta-text">
<p class="carta-line"><span class="carta-name">@if($slug)<a href="{{ route('public.dish',[$slug,$item->id]) }}">{{ $item->name }}</a>@else{{ $item->name }}@endif</span>@if($item->price_cents!==null)<span class="carta-price">{{ number_format($item->price_cents/100,2,',',' ') }} €@if($item->unit)<small>/{{ $item->unit }}</small>@endif</span>@endif</p>
@if($item->description)<p class="carta-desc">{{ $item->description }}</p>@endif
@if($item->allergens)<p class="carta-allergens">Alergénios: {{ implode(', ',\App\Domain\Restaurant\Allergens::labels($item->allergens)) }}.</p>@endif
</div>
</li>
@endforeach
</ul>
@if(isset($limit) && $category->items->count()>$limit)<a class="link-red carta-more" href="{{ $more ?? ($slug ? route('public.category',$slug) : '/menu') }}">Ver as {{ $category->items->count() }} opções <span aria-hidden="true">→</span></a>@endif
@if($category->note && empty($hideNote))<p class="carta-note">{{ $category->note }}</p>@endif
</section>
