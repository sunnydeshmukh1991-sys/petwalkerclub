@props(['b'])
<span class="pill pill-{{ $b->status }}">@if($b->status === 'ongoing')<span class="relative flex size-2"><span class="ping2 absolute inline-flex size-full rounded-full bg-ink"></span><span class="relative inline-flex size-2 rounded-full bg-ink"></span></span>@endif{{ $b->statusLabel() }}</span>
