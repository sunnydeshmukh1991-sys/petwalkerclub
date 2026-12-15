<x-layouts.app title="Requests" role="walker">
    <div x-data="{ n: {{ $items->count() }} }" x-init="setInterval(async () => { try { const r = await api('{{ route('walker.requests') }}'); if (r.count !== n) location.reload(); } catch(e){} }, 20000)">
        <div class="flex items-center justify-between mb-5"><h1 class="text-3xl font-bold">Walk requests ⚡</h1><span class="text-sm muted">Auto-refreshing</span></div>
        @forelse($items as $b)
            <div class="card p-5 mb-4 pop-in">
                <div class="flex items-start gap-4 flex-wrap">
                    <span class="avatar size-16 bg-sun! text-3xl">{{ $b->petType->emoji }}</span>
                    <div class="flex-1 min-w-[200px]">
                        <div class="flex gap-2 flex-wrap items-center"><b class="font-display text-xl">{{ $b->pet->name }}</b>@if($b->type === 'instant')<span class="pill bg-sun text-ink">⚡ Instant</span>@endif @if($b->preferred_walker_id)<span class="pill bg-pink text-ink">💌 Picked you</span>@endif @if($b->surge_multiplier > 1)<span class="pill bg-coral text-white">🔥 Surge</span>@endif</div>
                        <p class="muted">{{ $b->petType->name }} · {{ $b->pet->breed ?: 'Mixed' }} · {{ ucfirst($b->pet->size) }}</p>
                        <p class="mt-1 font-semibold">🕒 {{ local_time($b->start_at) }} · {{ $b->hours }}h</p>
                        <p class="font-semibold">📍 {{ $b->area->label() }}</p>
                    </div>
                    <div class="text-right"><b class="stat text-coral">{{ money($b->walker_earning) }}</b><p class="text-xs muted">you earn</p></div>
                </div>
                <div class="flex gap-2 mt-4">
                    <form method="POST" action="{{ route('walker.jobs.action', [$b, 'accept']) }}" class="flex-1">@csrf<button class="btn btn-mint w-full">Accept ✔</button></form>
                    <a href="{{ route('walker.jobs.show', $b) }}" class="btn btn-white">Details</a>
                    <form method="POST" action="{{ route('walker.jobs.action', [$b, 'decline']) }}">@csrf<button class="btn btn-white" aria-label="Decline">✕</button></form>
                </div>
            </div>
        @empty
            <x-empty emoji="🐕‍🦺" title="No requests right now" text="Stay online. New requests show up here and as push notifications." />
        @endforelse
    </div>
</x-layouts.app>
