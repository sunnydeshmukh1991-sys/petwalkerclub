<x-layouts.app title="Walker home" role="walker">
    <div class="grid md:grid-cols-[1.2fr_1fr] gap-5">
        <div class="card p-6 md:p-8 relative overflow-hidden transition-colors" :class="on ? 'bg-mint! text-white' : ''"
             x-data="{ on: @js($p->is_online), busy: false, watch: null,
                async toggle(){ this.busy = true; try { this.on = (await api('{{ route('walker.online') }}', { method: 'POST' })).online; if (this.on) { confetti(30); this.track(); } else this.stop(); toast(this.on ? 'You are online 🟢' : 'You are offline', 'ok'); } catch(e){ toast(e.message,'err') } this.busy = false; },
                track(){ if (!navigator.geolocation || this.watch) return; this.watch = navigator.geolocation.watchPosition(p => api('{{ route('walker.location') }}', { method: 'POST', body: { lat: p.coords.latitude, lng: p.coords.longitude } }).catch(()=>{}), () => {}, { enableHighAccuracy: true, maximumAge: 30000 }); },
                stop(){ if (this.watch) navigator.geolocation.clearWatch(this.watch); this.watch = null; } }"
             x-init="if (on) track()">
            <p class="font-display opacity-80">Hi {{ explode(' ', auth()->user()->displayName())[0] }} 👋</p>
            <h1 class="text-4xl font-bold mt-1" x-text="on ? 'You\'re online!' : 'You\'re offline'"></h1>
            <p class="mt-1 opacity-90" x-text="on ? 'Instant requests near you will ping you.' : 'Go online to get instant walk requests.'"></p>
            <div class="flex items-center gap-4 mt-6 relative z-10">
                <button class="toggle scale-125 origin-left" :class="on && 'on'" @click="toggle()" :disabled="busy" aria-label="Toggle online"></button>
                <b class="font-display text-lg ml-3" x-text="on ? 'ONLINE' : 'OFFLINE'"></b>
            </div>
            <div class="absolute -right-3 -bottom-4 text-[80px] sm:text-[110px] floaty select-none pointer-events-none" x-text="on ? '🦮' : '😴'"></div>
        </div>
        <a href="{{ route('walker.requests') }}" class="card card-hover bg-sun! text-ink p-6 md:p-8 flex flex-col justify-between">
            <span class="text-4xl">⚡</span>
            <div><b class="stat text-6xl">{{ $openCount }}</b><p class="font-display text-xl font-bold">open request{{ $openCount === 1 ? '' : 's' }} for you</p></div>
            <span class="font-bold">View requests →</span>
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-5">
        @foreach([['Today', money($stats['today']), '☀️'], ['This month', money($stats['month']), '📆'], ['Walks done', $stats['walks'], '🐾'], ['Pending payout', money($stats['pending_payout']), '💰']] as $i => [$l, $v, $e])
            <div class="card-flat p-4 pop-in" style="animation-delay:{{ $i * .05 }}s"><span class="text-2xl">{{ $e }}</span><p class="muted text-sm font-bold mt-1">{{ $l }}</p><b class="stat">{{ $v }}</b></div>
        @endforeach
    </div>
    <div class="card-flat p-4 mt-4 flex items-center gap-3"><x-avatar :user="auth()->user()" /><div class="flex-1"><b class="font-display">Your rating</b><br><x-stars :value="auth()->user()->rating_avg" :count="auth()->user()->rating_count" /></div></div>

    <h2 class="text-2xl font-bold mt-8 mb-3">Upcoming walks</h2>
    @forelse($upcoming as $b)
        @include('walker._job-card', ['b' => $b])
    @empty
        <x-empty emoji="🎾" title="No walks lined up" text="Accept requests to fill your schedule." />
    @endforelse
</x-layouts.app>
