<x-layouts.admin title="Live walkers">
    <div x-data="liveWalkers()" x-init="init()" class="space-y-5">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="card p-5 bg-mint! text-white"><p class="font-bold text-sm">🟢 Available now</p><b class="stat block mt-1" x-text="counts.free"></b></div>
            <div class="card p-5 bg-lilac! text-ink"><p class="font-bold text-sm">🦮 On a walk</p><b class="stat block mt-1" x-text="counts.walking"></b></div>
            <div class="card p-5 bg-sky! text-ink"><p class="font-bold text-sm">🚶 Heading to pickup</p><b class="stat block mt-1" x-text="counts.heading"></b></div>
            <div class="card p-5"><p class="font-bold text-sm">📡 No recent GPS</p><b class="stat block mt-1" x-text="counts.no_gps"></b></div>
        </div>

        <div class="grid xl:grid-cols-[minmax(0,1fr)_420px] gap-5 items-start">
            <div class="card p-2">
                <div class="flex items-center gap-2 px-2 pt-1 pb-2 text-sm">
                    <span class="relative flex size-3"><span class="absolute inline-flex h-full w-full rounded-full bg-mint opacity-75 animate-ping"></span><span class="relative inline-flex size-3 rounded-full bg-mint"></span></span>
                    <b class="font-display" x-text="counts.total + ' walker' + (counts.total === 1 ? '' : 's') + ' live'"></b>
                    <span class="ml-auto muted" x-text="'Updated ' + updated + ' · refreshes every 15 s'"></span>
                </div>
                @if($mapsKey)
                    <div x-ref="map" class="h-[520px] rounded-[18px] overflow-hidden"></div>
                @else
                    <div class="h-48 grid place-items-center text-center muted p-6 rounded-[18px] bg-[var(--soft)]">Add a Google Maps key in <a class="underline font-bold" href="{{ route('admin.settings', 'maps') }}">Settings → Google Maps</a> to see walkers on a map.</div>
                @endif
                <div class="flex flex-wrap gap-3 text-xs font-bold px-2 py-2"><span>🟢 Available</span><span>🟣 On a walk</span><span>🔵 Heading to pickup</span><span>⚪ No GPS in last 10 min</span></div>
            </div>

            <div class="card p-4 space-y-2 max-h-[620px] overflow-y-auto">
                <template x-if="!walkers.length"><p class="muted p-4 text-center">No walkers online right now 💤</p></template>
                <template x-for="w in walkers" :key="w.id">
                    <div class="card-flat p-3 cursor-pointer hover:-translate-y-0.5 transition" @click="focus(w)">
                        <div class="flex items-center gap-2">
                            <span class="size-3 rounded-full shrink-0" :style="'background:' + color(w)"></span>
                            <b class="font-display flex-1 truncate" x-text="w.name"></b>
                            <span class="pill text-xs!" x-text="{ free: 'Available', walking: 'On a walk', heading: 'Heading to pickup' }[w.state]"></span>
                        </div>
                        <p class="text-xs muted mt-1" x-text="(w.areas || 'No areas') + (w.rating ? ' · ⭐ ' + w.rating : '')"></p>
                        <p class="text-xs mt-1" :class="w.stale ? 'text-coral font-bold' : 'muted'" x-text="(w.lat ? '📍 Location ' : '📍 No location yet · ') + (w.lat ? w.seen : '')"></p>
                        <template x-if="w.booking"><a :href="w.booking.url" class="text-xs font-bold underline block mt-1" @click.stop x-text="'#' + w.booking.code + ' · ' + w.booking.pet + ' (' + w.booking.owner + ')'"></a></template>
                        <div class="flex gap-3 mt-2 text-xs font-bold"><a :href="'tel:' + w.phone" class="underline" @click.stop>📞 Call</a><a :href="w.url" class="underline" @click.stop>Profile →</a></div>
                    </div>
                </template>
            </div>
        </div>
    </div>
    <x-slot:scripts>
    <script>
    function liveWalkers() {
        return {
            walkers: @js($walkers), counts: @js($counts), updated: @js($updated), map: null, markers: {}, info: null, fitted: false,
            color(w) { return w.stale ? '#b8b5c6' : ({ free: '#5bbf6a', walking: '#b9a6ff', heading: '#7cc6ff' })[w.state]; },
            init() {
                @if($mapsKey)
                loadMaps(@js($mapsKey)).then(maps => {
                    this.map = new maps.Map(this.$refs.map, { center: @js($center), zoom: 12, disableDefaultUI: true, zoomControl: true, gestureHandling: 'greedy' });
                    this.info = new maps.InfoWindow();
                    this.draw();
                }).catch(() => {});
                @endif
                setInterval(() => this.refresh(), 15000);
            },
            async refresh() {
                try { const r = await api('{{ route('admin.walkers.live') }}'); this.walkers = r.walkers; this.counts = r.counts; this.updated = r.updated; this.draw(); } catch (e) {}
            },
            draw() {
                if (!this.map) return;
                const seen = {}, bounds = new google.maps.LatLngBounds(); let any = false;
                this.walkers.forEach(w => {
                    if (!w.lat) return;
                    seen[w.id] = true; any = true;
                    const pos = { lat: +w.lat, lng: +w.lng }; bounds.extend(pos);
                    const icon = { path: google.maps.SymbolPath.CIRCLE, scale: 11, fillColor: this.color(w), fillOpacity: 1, strokeColor: '#1d1a2f', strokeWeight: 3 };
                    let m = this.markers[w.id];
                    if (!m) { m = this.markers[w.id] = new google.maps.Marker({ map: this.map }); m.addListener('click', () => this.open(m._w, m)); }
                    m._w = w; m.setPosition(pos); m.setIcon(icon); m.setTitle(w.name);
                    m.setLabel({ text: w.name.split(' ').map(s => s[0]).join('').slice(0, 2).toUpperCase(), fontSize: '10px', fontWeight: '800', color: '#1d1a2f' });
                });
                Object.keys(this.markers).forEach(id => { if (!seen[id]) { this.markers[id].setMap(null); delete this.markers[id]; } });
                if (any && !this.fitted) { this.map.fitBounds(bounds, 60); if (this.map.getZoom() > 15) this.map.setZoom(15); this.fitted = true; }
            },
            open(w, m) {
                const st = { free: '🟢 Available', walking: '🟣 On a walk', heading: '🔵 Heading to pickup' }[w.state];
                const el = document.createElement('div'); el.style.cssText = 'font-family:Nunito,sans-serif;color:#1d1a2f;min-width:180px';
                const b = document.createElement('b'); b.textContent = w.name; el.appendChild(b);
                [st, w.areas, 'Location ' + w.seen, w.booking ? '#' + w.booking.code + ' · ' + w.booking.pet : ''].filter(Boolean).forEach(t => { const p = document.createElement('div'); p.style.fontSize = '12px'; p.textContent = t; el.appendChild(p); });
                const a = document.createElement('a'); a.href = w.url; a.textContent = 'Open profile →'; a.style.cssText = 'font-size:12px;font-weight:700'; el.appendChild(a);
                this.info.setContent(el); this.info.open({ map: this.map, anchor: m });
            },
            focus(w) {
                if (!this.map || !w.lat) return;
                this.map.panTo({ lat: +w.lat, lng: +w.lng }); this.map.setZoom(16);
                const m = this.markers[w.id]; if (m) this.open(w, m);
            },
        };
    }
    </script>
    </x-slot:scripts>
</x-layouts.admin>
