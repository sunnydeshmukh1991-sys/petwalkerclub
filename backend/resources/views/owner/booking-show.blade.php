@php($w = $b->walker)
@php($steps = ['searching' => 1, 'accepted' => 2, 'ongoing' => 3, 'completed' => 4])
@php($cur = $steps[$b->status] ?? 0)
<x-layouts.app :title="'Booking '.$b->code">
    <div x-data="live()" x-init="start()" class="grid lg:grid-cols-[1fr_340px] gap-6 items-start">
        <div class="space-y-5">
            <a href="{{ route('owner.bookings') }}" class="muted font-bold">← All bookings</a>
            <div class="card p-5 md:p-6">
                <div class="flex items-start gap-4 flex-wrap">
                    <span class="avatar size-16 bg-sun! text-3xl">@if($b->pet->photoUrl())<img src="{{ $b->pet->photoUrl() }}" alt="">@else{{ $b->petType->emoji ?? '🐾' }}@endif</span>
                    <div class="flex-1">
                        <p class="muted text-sm font-bold">#{{ $b->code }}</p>
                        <h1 class="text-3xl font-bold">{{ $b->pet->name }}'s walk</h1>
                        <div class="flex gap-2 flex-wrap mt-1"><x-status :b="$b" />@if($b->type === 'instant')<span class="pill bg-sun text-ink">⚡ Instant</span>@endif</div>
                    </div>
                </div>

                @if($cur > 0)
                <ol class="grid grid-cols-4 gap-1 mt-6 text-center text-xs font-display font-semibold">
                    @foreach(['Finding walker', 'Walker assigned', 'Walking', 'Done'] as $i => $s)
                        <li><div class="h-2.5 rounded-full border-2 border-[var(--line)] {{ $cur > $i ? 'bg-mint' : 'bg-[var(--soft)]' }} {{ $cur === $i + 1 && $b->status !== 'completed' ? 'animate-pulse' : '' }}"></div><span class="block mt-1 {{ $cur > $i ? '' : 'muted' }}">{{ $s }}</span></li>
                    @endforeach
                </ol>
                @endif
            </div>

            @if($b->status === 'pending_payment')
                <div class="card bg-sun! text-ink p-5 flex items-center gap-4 flex-wrap">
                    <span class="text-3xl">💳</span><div class="flex-1"><b class="font-display text-lg">Payment pending</b><p>Complete payment to send this request to walkers.</p></div>
                    <a href="{{ route('owner.bookings.pay', $b) }}" class="btn">Pay {{ money($b->total) }}</a>
                </div>
            @elseif($b->status === 'searching')
                <div class="card p-6 text-center">
                    <div class="relative size-24 mx-auto grid place-items-center"><span class="ping2 absolute inset-0 rounded-full bg-coral/40"></span><span class="text-5xl relative">🔎</span></div>
                    <h2 class="text-2xl font-bold mt-3">Finding your walker…</h2>
                    <p class="muted">{{ $b->preferred_walker_id ? 'Waiting for '.$b->preferredWalker->displayName().' to accept.' : "We've pinged walkers near you. Hang tight!" }}</p>
                </div>
            @endif

            @if($w && in_array($b->status, ['accepted', 'ongoing', 'completed']))
                <div class="card p-5">
                    <div class="flex items-center gap-4">
                        <x-avatar :user="$w" :size="64" />
                        <div class="flex-1"><p class="muted text-sm font-bold">Your walker</p><b class="font-display text-xl">{{ $w->displayName() }}</b><br><x-stars :value="$w->rating_avg" :count="$w->rating_count" /></div>
                        @if($b->isActive())<a href="tel:+91{{ $w->phone }}" class="btn btn-mint btn-sm">📞 Call</a>@endif
                    </div>
                    @if($b->status === 'accepted')
                        <div class="mt-5 rounded-2xl border-3 border-dashed border-[var(--line)] p-4 text-center bg-[var(--soft)]">
                            <p class="font-display font-semibold">Share this OTP when the walker arrives</p>
                            <div class="flex justify-center gap-2 mt-2">@foreach(str_split($b->start_otp) as $d)<span class="size-14 grid place-items-center card-flat font-display text-3xl font-bold">{{ $d }}</span>@endforeach</div>
                        </div>
                    @endif
                </div>
            @endif

            @if(in_array($b->status, ['accepted', 'ongoing']) && $mapsKey)
                <div class="card p-2"><div x-ref="map" class="h-72 rounded-[18px] overflow-hidden"></div><p class="text-xs muted p-2" x-text="seen ? 'Walker location updated ' + seen : 'Waiting for walker location…'"></p></div>
            @endif

            @if($canRate)
                <form method="POST" action="{{ route('owner.bookings.rate', $b) }}" class="card p-5 md:p-6" x-data="{ s: 0, h: 0 }">
                    @csrf
                    <h2 class="text-2xl font-bold">How was {{ $w->displayName() }}? ⭐</h2>
                    <div class="flex gap-1 mt-3" @mouseleave="h = 0">
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" class="text-5xl transition hover:scale-125" @mouseenter="h = {{ $i }}" @click="s = {{ $i }}" :class="(h || s) >= {{ $i }} ? 'text-coral' : 'opacity-25'" aria-label="{{ $i }} stars">★</button>
                        @endfor
                    </div>
                    <input type="hidden" name="stars" :value="s">
                    <textarea name="comment" class="input mt-3" placeholder="Say something nice (optional)" maxlength="500"></textarea>
                    <button class="btn mt-3" :disabled="!s" @click="confetti()">Submit rating</button>
                </form>
            @endif

            @if($b->ratings->isNotEmpty())
                <div class="card-flat p-5">
                    <h3 class="font-bold text-lg mb-2">Ratings</h3>
                    @foreach($b->ratings as $r)
                        <p><b>{{ $r->from_user_id === $b->owner_id ? 'You' : 'Walker' }}</b> gave <span class="text-coral">{{ str_repeat('★', $r->stars) }}</span> {{ $r->comment ? '“'.$r->comment.'”' : '' }}</p>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card p-5 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><span class="muted">Start</span><b class="text-right">{{ local_time($b->start_at) }}</b></div>
                <div class="flex justify-between"><span class="muted">Duration</span><b>{{ $b->hours }} hr</b></div>
                <div class="flex justify-between gap-3"><span class="muted">Area</span><b class="text-right">{{ $b->area->label() }}</b></div>
                <div><span class="muted">Address</span><p class="font-semibold">{{ $b->address }}</p></div>
                @if($b->instructions)<div><span class="muted">Notes</span><p>{{ $b->instructions }}</p></div>@endif
                <div class="border-t-2 border-dashed border-[var(--line)] pt-2 mt-2 space-y-1">
                    <div class="flex justify-between"><span class="muted">{{ money($b->hourly_rate) }} × {{ $b->hours }}h @if($b->surge_multiplier > 1)× {{ $b->surge_multiplier }} surge @endif</span><b>{{ money($b->subtotal) }}</b></div>
                    @if($b->tax > 0)<div class="flex justify-between"><span class="muted">Taxes</span><b>{{ money($b->tax) }}</b></div>@endif
                    <div class="flex justify-between text-lg"><span class="font-display">Total</span><b class="font-display">{{ money($b->total) }}</b></div>
                    <div class="flex justify-between"><span class="muted">Payment</span><span class="pill">{{ ucfirst($b->payment_status) }}</span></div>
                </div>
            </div>
            @if($b->canCancel())
                <form method="POST" action="{{ route('owner.bookings.cancel', $b) }}" class="card-flat p-4" x-data="{ o: false }">
                    @csrf
                    <button type="button" class="w-full font-bold underline" @click="o = !o">Cancel booking</button>
                    <div x-show="o" x-collapse x-cloak class="pt-3 space-y-2">
                        <p class="text-xs muted">Free until {{ \App\Services\Settings::get('free_cancel_hours') }}h before start (or before a walker accepts). After that, a {{ \App\Services\Settings::get('late_cancel_fee_pct') }}% fee applies.</p>
                        <input name="reason" class="input" placeholder="Reason (optional)" maxlength="255">
                        <button class="btn btn-ink w-full">Yes, cancel</button>
                    </div>
                </form>
            @endif
        </aside>
    </div>
    <x-slot:scripts>
    <script>
    function live() {
        return {
            seen: null, map: null, mk: null, home: null,
            start() {
                const active = @js(in_array($b->status, ['searching', 'accepted', 'ongoing']));
                if (!active) return;
                @if(in_array($b->status, ['accepted', 'ongoing']) && $mapsKey)
                loadMaps(@js($mapsKey)).then(maps => {
                    const c = { lat: {{ $b->lat ?? (float) \App\Services\Settings::get('default_map_lat') }}, lng: {{ $b->lng ?? (float) \App\Services\Settings::get('default_map_lng') }} };
                    this.map = new maps.Map(this.$refs.map, { center: c, zoom: 15, disableDefaultUI: true, zoomControl: true });
                    new maps.Marker({ map: this.map, position: c, label: '🏠' });
                    this.mk = new maps.Marker({ map: this.map, label: '🦮' });
                    this.poll();
                }).catch(() => {});
                @endif
                const status = @js($b->status);
                setInterval(() => this.poll(status), 15000);
            },
            async poll(status) {
                try {
                    const r = await api('{{ route('owner.bookings.live', $b) }}');
                    if (status && r.status !== status) { location.reload(); return; }
                    if (r.walker?.lat && this.mk) { this.mk.setPosition({ lat: +r.walker.lat, lng: +r.walker.lng }); this.seen = r.walker.at; }
                } catch (e) {}
            },
        };
    }
    </script>
    </x-slot:scripts>
</x-layouts.app>
