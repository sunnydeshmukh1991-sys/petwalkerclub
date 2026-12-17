@php($mine = $b->walker_id === auth()->id())
<x-layouts.app :title="'Walk '.$b->code" role="walker">
    <div class="grid lg:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">
        <div class="space-y-5">
            <a href="{{ $isOpen ? route('walker.requests') : route('walker.jobs') }}" class="muted font-bold">← Back</a>
            <div class="card p-5 md:p-6">
                <div class="flex items-start gap-4 flex-wrap">
                    <span class="avatar size-20 bg-sun! text-4xl">@if($b->pet->photoUrl())<img src="{{ $b->pet->photoUrl() }}" alt="">@else{{ $b->petType->emoji }}@endif</span>
                    <div class="flex-1">
                        <p class="muted text-sm font-bold">#{{ $b->code }}</p>
                        <h1 class="text-3xl font-bold">{{ $b->pet->name }}</h1>
                        <p class="muted">{{ $b->petType->name }} · {{ $b->pet->breed ?: 'Mixed' }} · {{ ucfirst($b->pet->size) }}{{ $b->pet->ageLabel() ? ' · '.$b->pet->ageLabel() : '' }}</p>
                        @if($b->pet->hasVaccine())<span class="chip text-xs! py-0.5! mt-1">💉 Vaccinated</span>@endif
                        <div class="mt-1">@if($mine)<x-status :b="$b" />@else<span class="pill pill-searching">Open request</span>@endif</div>
                    </div>
                </div>
                @if($b->pet->notes)<div class="mt-4 rounded-2xl bg-[var(--soft)] p-4"><b class="font-display">🐾 About {{ $b->pet->name }}</b><p class="mt-1">{{ $b->pet->notes }}</p></div>@endif
                @if($b->instructions)<div class="mt-3 rounded-2xl bg-[var(--soft)] p-4"><b class="font-display">📝 Owner's instructions</b><p class="mt-1">{{ $b->instructions }}</p></div>@endif
            </div>

            @if($isOpen)
                <div class="card p-5 flex gap-2">
                    <form method="POST" action="{{ route('walker.jobs.action', [$b, 'accept']) }}" class="flex-1">@csrf<button class="btn btn-mint w-full text-lg">Accept & earn {{ money($b->walker_earning) }}</button></form>
                    <form method="POST" action="{{ route('walker.jobs.action', [$b, 'decline']) }}">@csrf<button class="btn btn-white">Decline</button></form>
                </div>
            @elseif($b->status === 'accepted')
                <form method="POST" action="{{ route('walker.jobs.action', [$b, 'start']) }}" class="card p-5 md:p-6 space-y-3" x-data x-init="shareLocation('{{ route('walker.location') }}', 10)">
                    @csrf
                    <h2 class="text-2xl font-bold">Start the walk 🔐</h2>
                    <p class="muted">Ask {{ $b->owner->displayName() }} for the 4-digit OTP when you pick up {{ $b->pet->name }}.</p>
                    <input name="otp" class="input text-center text-3xl tracking-[.6em] font-bold" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" required>
                    <button class="btn w-full text-lg">Start walk</button>
                </form>
                <form method="POST" action="{{ route('walker.jobs.action', [$b, 'release']) }}" class="text-center" onsubmit="return confirm('Release this walk? It goes back to other walkers.')">@csrf<button class="underline muted text-sm">Can't make it? Release walk</button></form>
            @elseif($b->status === 'ongoing')
                <div class="card bg-lilac! text-ink p-6 text-center" x-data="{ s: {{ (int) now()->diffInSeconds($b->started_at, true) }}, gps: 'starting' }"
                     x-init="setInterval(() => s++, 1000); shareLocation('{{ route('walker.location') }}', 5, (st) => gps = st)">
                    <p class="font-display font-bold">Walk in progress 🦮</p>
                    <b class="font-display text-6xl tabular-nums" x-text="[Math.floor(s/3600), Math.floor(s%3600/60), s%60].map(n => String(n).padStart(2,'0')).join(':')"></b>
                    <p class="text-sm">of {{ $b->hours }}h</p>
                    <p class="text-sm font-bold mt-1" x-text="{ ok: '🟢 Sharing live location with the pet parent', starting: '📡 Getting your GPS…', retry: '🟡 Weak internet, retrying…', denied: '🔴 Location blocked. Allow location for this site.', error: '🟡 Looking for GPS signal…', unsupported: '🔴 This browser cannot share location' }[gps]"></p>
                    <p class="text-xs opacity-75">Keep this screen open during the walk. For screen-off tracking use the Android app.</p>
                    <form method="POST" action="{{ route('walker.jobs.action', [$b, 'complete']) }}" class="mt-4">@csrf<button class="btn btn-ink w-full text-lg">Finish walk ✅</button></form>
                </div>
            @endif

            @if($canRate)
                <form method="POST" action="{{ route('walker.jobs.rate', $b) }}" class="card p-5 md:p-6" x-data="{ s: 0 }">
                    @csrf
                    <h2 class="text-2xl font-bold">Rate {{ $b->owner->displayName() }} ⭐</h2>
                    <div class="flex gap-1 mt-3">@for($i = 1; $i <= 5; $i++)<button type="button" class="text-5xl transition hover:scale-125" @click="s = {{ $i }}" :class="s >= {{ $i }} ? 'text-coral' : 'opacity-25'" aria-label="{{ $i }} stars">★</button>@endfor</div>
                    <input type="hidden" name="stars" :value="s">
                    <textarea name="comment" class="input mt-3" placeholder="How was the pet parent? (optional)" maxlength="500"></textarea>
                    <button class="btn mt-3" :disabled="!s">Submit rating</button>
                </form>
            @endif
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card p-5 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><span class="muted">Start</span><b class="text-right">{{ local_time($b->start_at) }}</b></div>
                <div class="flex justify-between"><span class="muted">Duration</span><b>{{ $b->hours }} hr</b></div>
                <div class="flex justify-between gap-3"><span class="muted">Area</span><b class="text-right">{{ $b->area->label() }}</b></div>
                <div class="flex justify-between text-lg border-t-2 border-dashed border-[var(--line)] pt-2"><span class="font-display">You earn</span><b class="font-display text-coral">{{ money($b->walker_earning) }}</b></div>
            </div>
            @if($mine && in_array($b->status, ['accepted', 'ongoing']))
                <div class="card p-5 space-y-3">
                    <div class="flex items-center gap-3"><x-avatar :user="$b->owner" /><div class="flex-1"><b class="font-display">{{ $b->owner->displayName() }}</b><br><x-stars :value="$b->owner->rating_avg" :count="$b->owner->rating_count" /></div><a href="tel:+91{{ $b->owner->phone }}" class="btn btn-mint btn-sm">📞</a></div>
                    <p class="font-semibold">📍 {{ $b->address }}</p>
                    <a target="_blank" rel="noopener" class="btn btn-white btn-sm w-full" href="https://www.google.com/maps/dir/?api=1&destination={{ $b->lat ? $b->lat.','.$b->lng : urlencode($b->address) }}">🧭 Open in Google Maps</a>
                </div>
            @elseif($isOpen)
                <div class="card-flat p-4 text-sm muted">Exact address and owner contact are shown after you accept.</div>
            @endif
        </aside>
    </div>
</x-layouts.app>
