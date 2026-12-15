@props(['value' => 0, 'count' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-display font-semibold text-sm']) }}>
    <span class="text-coral">★</span>{{ $value > 0 ? number_format($value, 1) : 'New' }}@if($count !== null && $count > 0)<span class="muted font-normal">({{ $count }})</span>@endif
</span>
