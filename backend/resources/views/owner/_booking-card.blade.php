<a href="{{ route('owner.bookings.show', $b) }}" class="card-flat card-hover flex items-center gap-4 p-4 mb-3">
    <span class="avatar size-14 bg-sun! text-2xl">{{ $b->petType->emoji ?? '🐾' }}</span>
    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2 flex-wrap"><b class="font-display text-lg">{{ $b->pet->name }}</b><x-status :b="$b" />@if($b->type === 'instant')<span class="pill bg-sun text-ink">⚡ Instant</span>@endif</div>
        <p class="muted text-sm truncate">{{ local_time($b->start_at) }} · {{ $b->hours }}h · {{ $b->walker?->displayName() ?? 'Walker TBD' }}</p>
    </div>
    <b class="font-display text-lg">{{ \App\Services\Settings::money($b->total) }}</b>
</a>
