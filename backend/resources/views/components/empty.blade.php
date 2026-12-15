@props(['emoji' => '🐾', 'title', 'text' => null])
<div class="card-flat p-10 text-center">
    <div class="text-6xl floaty inline-block">{{ $emoji }}</div>
    <h3 class="text-2xl font-bold mt-3">{{ $title }}</h3>
    @if($text)<p class="muted mt-1 max-w-md mx-auto">{{ $text }}</p>@endif
    @if(trim($slot))<div class="mt-5">{{ $slot }}</div>@endif
</div>
