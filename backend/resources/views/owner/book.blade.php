@php($mapsKey = \App\Services\Settings::get('google_maps_key'))
@php($tzNow = now()->timezone($tz))
<x-layouts.app title="Book a walk">
    <div x-data="booker()" x-init="init()" class="grid lg:grid-cols-[minmax(0,1fr)_340px] xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
        <div class="space-y-5 min-w-0">
            <h1 class="text-3xl md:text-4xl font-bold">Book a walk 🦮</h1>

            {{-- 1. Pet --}}
            <section class="card p-5 md:p-6">
                <h2 class="text-xl font-bold mb-3"><span class="text-coral">1.</span> Who's going out?</h2>
                <div class="flex gap-3 overflow-x-auto pb-1">
                    @foreach($pets as $p)
                        <button type="button" @click="f.pet_id = {{ $p->id }}; refresh()" class="shrink-0 card-flat p-3 w-28 text-center transition"
                                :class="f.pet_id === {{ $p->id }} ? 'bg-ink! text-[var(--bg)] -translate-y-1' : 'hover:-translate-y-1'">
                            <span class="avatar size-14 mx-auto bg-sun! text-2xl">@if($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="">@else{{ $p->petType->emoji }}@endif</span>
                            <b class="block mt-1 font-display truncate">{{ $p->name }}</b><span class="text-xs opacity-75">{{ $p->petType->name }}</span>@unless($p->hasVaccine())<span class="block text-[10px] font-bold text-coral">⚠️ Vaccine cert</span>@endunless
                        </button>
                    @endforeach
                    <a href="{{ route('owner.pets.create') }}" class="shrink-0 card-flat p-3 w-28 grid place-items-center text-center border-dashed! hover:-translate-y-1 transition"><span class="text-3xl">＋</span><span class="text-xs font-bold">Add pet</span></a>
                </div>
            </section>

            {{-- 2. When --}}
            <section class="card p-5 md:p-6">
                <h2 class="text-xl font-bold mb-3"><span class="text-coral">2.</span> When?</h2>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" @click="f.type = 'instant'; refresh()" class="card-flat p-4 text-left transition" :class="f.type === 'instant' ? 'bg-sun! text-ink -translate-y-1 shadow-[4px_4px_0_var(--line)]' : ''">
                        <span class="text-3xl">⚡</span><b class="block font-display text-lg">Right now</b><span class="text-sm opacity-75">Walker in ~{{ $leadMin }} min</span>
                    </button>
                    <button type="button" @click="f.type = 'scheduled'; refresh()" class="card-flat p-4 text-left transition" :class="f.type === 'scheduled' ? 'bg-sun! text-ink -translate-y-1 shadow-[4px_4px_0_var(--line)]' : ''">
                        <span class="text-3xl">📅</span><b class="block font-display text-lg">Schedule</b><span class="text-sm opacity-75">Pick date & time</span>
                    </button>
                </div>
                <div x-show="f.type === 'scheduled'" x-collapse x-cloak class="mt-4">
                    <div class="flex gap-2 overflow-x-auto pb-2">
                        <template x-for="d in days" :key="d.v">
                            <button type="button" @click="date = d.v; refresh()" class="shrink-0 card-flat w-16 py-2 text-center transition" :class="date === d.v ? 'bg-ink! text-[var(--bg)]' : ''">
                                <span class="block text-xs font-bold uppercase" x-text="d.w"></span><b class="block font-display text-2xl" x-text="d.d"></b><span class="block text-xs" x-text="d.m"></span>
                            </button>
                        </template>
                    </div>
                    <div class="flex gap-2 flex-wrap mt-2">
                        <template x-for="t in slots()" :key="t.v">
                            <button type="button" @click="time = t.v; refresh()" class="chip" :class="time === t.v && 'on'" x-text="t.l"></button>
                        </template>
                        <p x-show="slots().length === 0" class="muted">No slots left today. Pick another day.</p>
                    </div>
                </div>
                <div class="mt-5">
                    <span class="label">How long?</span>
                    <div class="flex items-center gap-3">
                        <button type="button" class="btn btn-white !px-4" @click="f.hours = Math.max({{ $minH }}, f.hours - 1); refresh()" :disabled="f.hours <= {{ $minH }}">−</button>
                        <b class="font-display text-3xl w-24 text-center" x-text="f.hours + (f.hours > 1 ? ' hrs' : ' hr')"></b>
                        <button type="button" class="btn btn-white !px-4" @click="f.hours = Math.min({{ $maxH }}, f.hours + 1); refresh()" :disabled="f.hours >= {{ $maxH }}">＋</button>
                    </div>
                </div>
            </section>

            {{-- 3. Where --}}
            <section class="card p-5 md:p-6">
                <h2 class="text-xl font-bold mb-3"><span class="text-coral">3.</span> Where?</h2>
                @if($areas->isEmpty())
                    <p class="muted">We're not live in any area yet. Check back soon!</p>
                @else
                <label class="label" for="area">Area</label>
                <select id="area" class="input" x-model.number="f.area_id" @change="refresh()">
                    <option value="">Select your area</option>
                    @foreach($areas->groupBy('city') as $city => $list)
                        <optgroup label="{{ $city }}">@foreach($list as $a)<option value="{{ $a->id }}">{{ $a->name }}{{ $a->pincode ? ' ('.$a->pincode.')' : '' }}</option>@endforeach</optgroup>
                    @endforeach
                </select>
                <label class="label mt-4" for="address">Pickup address</label>
                <input id="address" x-ref="addr" x-model="f.address" class="input" placeholder="Flat, building, street, landmark" maxlength="500" autocomplete="street-address">
                @if($mapsKey)
                    <div class="flex gap-2 mt-2"><button type="button" class="btn btn-white btn-sm" @click="locate()">📍 Use my location</button><span class="text-sm muted self-center" x-show="f.lat" x-cloak>Pin set ✔ (drag to adjust)</span></div>
                    <div x-ref="map" class="mt-3 h-56 rounded-2xl border-3 border-[var(--line)] overflow-hidden bg-[var(--soft)]"></div>
                @endif
                <label class="label mt-4" for="instructions">Instructions (optional)</label>
                <textarea id="instructions" x-model="f.instructions" class="input" maxlength="1000" placeholder="Gate code, leash location, favourite route…"></textarea>
                @endif
            </section>

            {{-- 4. Walker --}}
            <section class="card p-5 md:p-6">
                <div class="flex items-center justify-between gap-3 flex-wrap mb-3">
                    <h2 class="text-xl font-bold"><span class="text-coral">4.</span> Pick a walker</h2>
                    <span class="pill" x-show="quote" x-cloak x-text="walkers.length + ' available'"></span>
                </div>
                <div x-show="!ready()" class="muted">Choose pet, time and area to see walkers 👀</div>
                <div x-show="ready()" x-cloak class="space-y-2">
                    <button type="button" @click="f.walker_id = null" class="w-full card-flat p-4 flex items-center gap-3 text-left transition" :class="!f.walker_id ? 'bg-mint! text-white' : ''">
                        <span class="text-3xl">✨</span><span class="flex-1"><b class="font-display text-lg">Auto-match me</b><br><span class="text-sm opacity-85">Fastest. We'll ask the best-rated walkers nearby.</span></span><span x-show="!f.walker_id">✔</span>
                    </button>
                    <div x-show="loading" class="grid gap-2"><template x-for="i in 3"><div class="h-20 rounded-[20px] bg-[var(--soft)] animate-pulse"></div></template></div>
                    <template x-for="w in walkers" :key="w.id">
                        <button type="button" @click="f.walker_id = w.id" class="w-full card-flat p-4 flex items-center gap-3 text-left transition hover:-translate-y-0.5" :class="f.walker_id === w.id ? 'bg-ink! text-[var(--bg)]' : ''">
                            <span class="avatar size-14 relative"><template x-if="w.avatar"><img :src="w.avatar" alt=""></template><span x-show="!w.avatar" x-text="w.initials"></span></span>
                            <span class="flex-1 min-w-0">
                                <span class="flex items-center gap-2"><b class="font-display text-lg truncate" x-text="w.name"></b><span x-show="w.online" class="size-2.5 rounded-full bg-mint border-2 border-[var(--line)]" title="Online"></span></span>
                                <span class="text-sm opacity-80"><span class="text-coral">★</span> <span x-text="w.reviews ? w.rating.toFixed(1) + ' (' + w.reviews + ')' : 'New'"></span> · <span x-text="w.exp + ' yr exp'"></span></span>
                                <span class="block text-sm opacity-70 truncate" x-text="w.bio"></span>
                            </span>
                            <span x-show="f.walker_id === w.id">✔</span>
                        </button>
                    </template>
                    <p x-show="!loading && quote && walkers.length === 0" class="card-flat p-4 bg-[var(--soft)]">😴 No walker is free for this exact slot right now. Book anyway and we'll notify walkers as they come online, or try another time.</p>
                </div>
            </section>
        </div>

        {{-- Summary --}}
        <aside class="lg:sticky lg:top-24">
            <div class="card p-5 md:p-6">
                <h2 class="text-xl font-bold">Summary</h2>
                <div class="mt-3 space-y-2 text-sm" x-show="quote" x-cloak>
                    <div class="flex justify-between"><span class="muted">When</span><b x-text="startLabel"></b></div>
                    <div class="flex justify-between"><span class="muted">Rate</span><b x-text="quote?.fmt.rate + '/hr × ' + f.hours"></b></div>
                    <div class="flex justify-between" x-show="quote?.surge_multiplier > 1"><span class="text-coral font-bold">⚡ Surge <span x-text="quote?.surge_names?.join(', ')"></span></span><b class="text-coral" x-text="'×' + quote?.surge_multiplier"></b></div>
                    <div class="flex justify-between"><span class="muted">Subtotal</span><b x-text="quote?.fmt.subtotal"></b></div>
                    <div class="flex justify-between" x-show="quote?.tax > 0"><span class="muted">Taxes</span><b x-text="quote?.fmt.tax"></b></div>
                    <div class="flex justify-between items-end border-t-2 border-dashed border-[var(--line)] pt-3 mt-3"><span class="font-display text-lg">Total</span><b class="font-display text-3xl" x-text="quote?.fmt.total"></b></div>
                </div>
                <p x-show="!quote" class="muted text-sm mt-2">Fill in the details to see the price.</p>
                <button class="btn w-full mt-5 text-lg" @click="submit()" :disabled="!quote || busy || f.address.trim().length < 5">
                    <span x-show="!busy">Continue to pay →</span><span x-show="busy" x-cloak>Creating booking…</span>
                </button>
                <p class="text-xs muted mt-3 text-center">🔒 Secure payment by Cashfree · Free cancellation up to {{ \App\Services\Settings::get('free_cancel_hours') }}h before</p>
                <div class="mt-3 rounded-2xl border-2 border-dashed border-[var(--line)] bg-[var(--soft)] p-3 text-xs leading-relaxed"><b>ℹ️ Please note:</b> Booking is accepted subject to availability of the walker. If no walker is available, your payment will be refunded within 2 days.</div>
            </div>
        </aside>
    </div>

    <x-slot:scripts>
    <script>
    function booker() {
        const params = new URLSearchParams(location.search);
        const pets = @js($pets->pluck('id'));
        return {
            f: {
                pet_id: pets.includes(+params.get('pet')) ? +params.get('pet') : (pets.length === 1 ? pets[0] : null),
                type: params.get('type') === 'scheduled' ? 'scheduled' : 'instant',
                hours: {{ $minH }}, area_id: {{ $areas->count() === 1 ? $areas->first()->id : 'null' }}, address: '', lat: null, lng: null, instructions: '', walker_id: null,
            },
            date: null, time: null, days: [], quote: null, walkers: [], startLabel: '', loading: false, busy: false, seq: 0, map: null, marker: null,
            init() {
                const base = new Date(@js($tzNow->format('Y-m-d')) + 'T00:00:00');
                const W = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'], M = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                for (let i = 0; i <= {{ $daysAhead }}; i++) {
                    const d = new Date(base); d.setDate(d.getDate() + i);
                    const v = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                    this.days.push({ v, w: i === 0 ? 'Today' : (i === 1 ? 'Tmrw' : W[d.getDay()]), d: d.getDate(), m: M[d.getMonth()] });
                }
                this.date = this.days[0].v;
                if (this.slots().length === 0) this.date = this.days[1].v;
                this.time = this.slots()[0]?.v ?? null;
                @if($mapsKey) this.$nextTick(() => this.initMap()); @endif
                this.refresh();
            },
            slots() {
                const out = [], nowMin = {{ $tzNow->hour * 60 + $tzNow->minute }} + 45, today = this.date === this.days[0]?.v;
                for (let m = 6 * 60; m <= 21 * 60; m += 30) {
                    if (today && m < nowMin) continue;
                    const h = Math.floor(m / 60), mm = m % 60, v = String(h).padStart(2, '0') + ':' + String(mm).padStart(2, '0');
                    out.push({ v, l: ((h % 12) || 12) + (mm ? ':30' : '') + (h < 12 ? ' am' : ' pm') });
                }
                return out;
            },
            ready() { return this.f.pet_id && this.f.area_id && (this.f.type === 'instant' || (this.date && this.time)); },
            payload() { return { ...this.f, start_at: this.f.type === 'scheduled' ? this.date + ' ' + this.time : null }; },
            async refresh() {
                if (this.f.type === 'scheduled' && !this.slots().some(s => s.v === this.time)) this.time = this.slots()[0]?.v ?? null;
                if (!this.ready()) { this.quote = null; return; }
                const my = ++this.seq; this.loading = true;
                try {
                    const r = await api('{{ route('owner.book.quote') }}', { method: 'POST', body: this.payload() });
                    if (my !== this.seq) return;
                    this.quote = r.quote; this.walkers = r.walkers; this.startLabel = r.start_label;
                    if (this.f.walker_id && !r.walkers.some(w => w.id === this.f.walker_id)) this.f.walker_id = null;
                } catch (e) { if (my === this.seq) { this.quote = null; toast(e.message, 'err'); } }
                if (my === this.seq) this.loading = false;
            },
            async submit() {
                if (this.f.address.trim().length < 5) return toast('Add your pickup address', 'err');
                this.busy = true;
                try { const r = await api('{{ route('owner.book.store') }}', { method: 'POST', body: this.payload() }); location.href = r.redirect; }
                catch (e) { toast(e.message, 'err'); this.busy = false; this.refresh(); }
            },
            async initMap() {
                try {
                    const maps = await loadMaps(@js($mapsKey));
                    const center = { lat: {{ (float) \App\Services\Settings::get('default_map_lat') }}, lng: {{ (float) \App\Services\Settings::get('default_map_lng') }} };
                    this.map = new maps.Map(this.$refs.map, { center, zoom: 13, disableDefaultUI: true, zoomControl: true });
                    this.marker = new maps.Marker({ map: this.map, position: center, draggable: true });
                    this.marker.addListener('dragend', () => { const p = this.marker.getPosition(); this.f.lat = p.lat(); this.f.lng = p.lng(); });
                    this.map.addListener('click', (e) => { this.marker.setPosition(e.latLng); this.f.lat = e.latLng.lat(); this.f.lng = e.latLng.lng(); });
                    const ac = new maps.places.Autocomplete(this.$refs.addr, { componentRestrictions: { country: 'in' }, fields: ['formatted_address', 'geometry'] });
                    ac.addListener('place_changed', () => {
                        const p = ac.getPlace(); if (!p.geometry) return;
                        this.f.address = p.formatted_address; this.setPin(p.geometry.location.lat(), p.geometry.location.lng());
                    });
                } catch (e) { this.$refs.map?.remove(); }
            },
            setPin(lat, lng) { this.f.lat = lat; this.f.lng = lng; if (this.map) { this.map.setCenter({ lat, lng }); this.map.setZoom(16); this.marker.setPosition({ lat, lng }); } },
            locate() {
                if (!navigator.geolocation) return toast('Location not supported', 'err');
                navigator.geolocation.getCurrentPosition(p => this.setPin(p.coords.latitude, p.coords.longitude), () => toast('Could not get your location', 'err'), { enableHighAccuracy: true, timeout: 10000 });
            },
        };
    }
    </script>
    </x-slot:scripts>
</x-layouts.app>
