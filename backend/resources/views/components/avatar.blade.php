@props(['user', 'size' => 44])
<span {{ $attributes->merge(['class' => 'avatar']) }} style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(12, intval($size/2.8)) }}px">
    @if($user?->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="" loading="lazy">@else{{ $user?->initials() ?? '🐾' }}@endif
</span>
