<a href="{{ route('walker.jobs.show', $b) }}" class="card-flat card-hover flex items-center gap-4 p-4 mb-3">
    <span class="avatar size-14 bg-sun! text-2xl">{{ $b->petType->emoji ?? '🐾' }}</span>
    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2 flex-wrap"><b class="font-display text-lg">{{ $b->pet->name }}</b><span class="muted text-sm">{{ $b->pet->breed }} · {{ ucfirst($b->pet->size) }}</span>@if($b->status !== 'searching')<x-status :b="$b" />@endif @if($b->type === 'instant')<span class="pill bg-sun text-ink">⚡ Instant</span>@endif</div>
        <p class="muted text-sm truncate">{{ local_time($b->start_at) }} · {{ $b->hours }}h · 📍 {{ $b->area->name }}</p>
    </div>
    <b class="font-display text-lg text-right">{{ money($b->walker_earning) }}<span class="block text-xs muted font-normal">you earn</span></b>
</a>
