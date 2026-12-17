<x-layouts.admin :title="'Booking '.$b->code">
    <div class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5 items-start">
        <div class="space-y-5">
            <div class="card p-5">
                <div class="flex flex-wrap items-center gap-2"><x-status :b="$b" /><span class="pill">{{ $b->type === 'instant' ? '⚡ Instant' : '📅 Scheduled' }}</span><span class="pill">Payment: {{ ucfirst($b->payment_status) }}</span>@if($b->walker_paid_out)<span class="pill pill-completed">Walker paid</span>@endif</div>
                <div class="grid sm:grid-cols-2 gap-4 mt-4 text-sm">
                    <div><p class="muted">Start</p><b>{{ local_time($b->start_at) }} · {{ $b->hours }}h</b></div>
                    <div><p class="muted">Created</p><b>{{ local_time($b->created_at) }}</b></div>
                    <div><p class="muted">Area</p><b>{{ $b->area->label() }}</b></div>
                    <div><p class="muted">Pet</p><b>{{ $b->petType->emoji }} {{ $b->pet->name }} ({{ $b->pet->breed ?: $b->petType->name }}, {{ $b->pet->size }}{{ $b->pet->ageLabel() ? ', '.$b->pet->ageLabel() : '' }})</b> @if($b->pet->hasVaccine())<a class="underline font-bold text-sm block" target="_blank" href="{{ route('admin.pets.vaccine', $b->pet) }}">💉 View vaccine certificate</a>@else<span class="text-sm font-bold text-coral block">No vaccine certificate</span>@endif</div>
                    <div class="sm:col-span-2"><p class="muted">Address</p><b>{{ $b->address }}</b>@if($b->lat) <a class="underline" target="_blank" rel="noopener" href="https://maps.google.com/?q={{ $b->lat }},{{ $b->lng }}">map</a>@endif</div>
                    @if($b->instructions)<div class="sm:col-span-2"><p class="muted">Instructions</p><p>{{ $b->instructions }}</p></div>@endif
                    <div><p class="muted">Start OTP</p><b class="font-display tracking-widest">{{ $b->start_otp }}</b></div>
                    @if($b->status === 'cancelled')<div><p class="muted">Cancelled by</p><b>{{ $b->cancelled_by }}</b> — {{ $b->cancel_reason }}</div>@endif
                </div>
                <div class="grid grid-cols-4 gap-2 mt-5 text-center text-xs">
                    @foreach(['Accepted' => $b->accepted_at, 'Started' => $b->started_at, 'Completed' => $b->completed_at, 'Cancelled' => $b->cancelled_at] as $l => $t)
                        <div class="rounded-xl p-2 bg-[var(--soft)]"><b>{{ $l }}</b><br>{{ $t ? local_time($t, 'd M h:i A') : '—' }}</div>
                    @endforeach
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-5">
                @foreach(['Owner' => $b->owner, 'Walker' => $b->walker] as $l => $u)
                    <div class="card p-5">
                        <p class="muted font-bold text-sm">{{ $l }}</p>
                        @if($u)
                            <a href="{{ $u->isWalker() ? route('admin.walkers.show', $u) : route('admin.owners.show', $u) }}" class="flex items-center gap-3 mt-2"><x-avatar :user="$u" /><span><b class="font-display">{{ $u->displayName() }}</b><br><span class="muted text-sm">+91 {{ $u->phone }}</span></span></a>
                            <x-stars class="mt-2" :value="$u->rating_avg" :count="$u->rating_count" />
                        @else
                            <p class="mt-2 muted">Not assigned{{ $b->preferredWalker ? ' (requested: '.$b->preferredWalker->displayName().')' : '' }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="card p-5">
                <h2 class="text-lg font-bold mb-2">Payments</h2>
                <table class="table"><thead><tr><th>Order</th><th>Amount</th><th>Status</th><th>Method</th><th>Refund</th><th>When</th></tr></thead><tbody>
                    @forelse($b->payments as $p)
                        <tr><td class="font-mono text-xs">{{ $p->order_id }}</td><td>{{ money($p->amount) }}</td><td><span class="pill">{{ $p->status }}</span></td><td>{{ $p->method ?? '—' }}</td><td>{{ $p->refund_id ? money($p->meta['refund_amount'] ?? 0) : '—' }}</td><td>{{ local_time($p->created_at, 'd M h:i A') }}</td></tr>
                    @empty <tr><td colspan="6" class="muted">No payment attempts.</td></tr> @endforelse
                </tbody></table>
                @if($b->payment_status !== 'paid' && $b->payments->isNotEmpty())
                    <form method="POST" action="{{ route('admin.bookings.verify', $b) }}" class="mt-3">@csrf<button class="btn btn-white btn-sm">🔄 Re-check with Cashfree</button></form>
                @endif
            </div>

            @if($b->ratings->isNotEmpty())
                <div class="card p-5"><h2 class="text-lg font-bold mb-2">Ratings</h2>
                    @foreach($b->ratings as $r)<p><b>{{ $r->from->displayName() }}</b> <span class="text-coral">{{ str_repeat('★', $r->stars) }}</span> {{ $r->comment }}</p>@endforeach
                </div>
            @endif
            @php($mapsKey = \App\Services\Settings::get('google_maps_key'))
            @php($route = $b->locations()->orderBy('id')->limit(3000)->get(['lat', 'lng']))
            @if($mapsKey && $route->count())
                <div class="card p-2" x-data x-init="loadMaps(@js($mapsKey)).then(maps => {
                        const path = @js($route->map(fn ($l) => ['lat' => $l->lat, 'lng' => $l->lng]));
                        const home = { lat: {{ (float) ($b->lat ?? \App\Services\Settings::get('default_map_lat')) }}, lng: {{ (float) ($b->lng ?? \App\Services\Settings::get('default_map_lng')) }} };
                        const m = new maps.Map($refs.m, { center: home, zoom: 15, disableDefaultUI: true, zoomControl: true });
                        new maps.Marker({ map: m, position: home, label: '🏠' });
                        new maps.Polyline({ map: m, path, strokeColor: '#ff5a36', strokeWeight: 5 });
                        new maps.Marker({ map: m, position: path[path.length - 1], label: '🦮' });
                        const bd = new maps.LatLngBounds(); path.forEach(p => bd.extend(p)); bd.extend(home); m.fitBounds(bd, 30);
                    }).catch(() => {})">
                    <div class="flex items-center px-2 pt-1 pb-2"><b class="font-display">🗺️ Walk route</b><span class="ml-auto pill">👣 {{ number_format($b->distance_m / 1000, 2) }} km · {{ $route->count() }} GPS points</span></div>
                    <div x-ref="m" class="h-72 rounded-[18px] overflow-hidden"></div>
                </div>
            @elseif($route->count() || $b->distance_m)
                <div class="card p-5"><b>👣 Walked {{ number_format($b->distance_m / 1000, 2) }} km</b> <span class="muted">({{ $route->count() }} GPS points, add a Google Maps key to see the route)</span></div>
            @endif
        </div>

        <aside class="space-y-5">
            <div class="card p-5 text-sm space-y-1.5">
                <h2 class="text-lg font-bold mb-2">Money</h2>
                <div class="flex justify-between"><span class="muted">Rate</span><b>{{ money($b->hourly_rate) }}/h × {{ $b->hours }}</b></div>
                <div class="flex justify-between"><span class="muted">Surge</span><b>×{{ $b->surge_multiplier }}</b></div>
                <div class="flex justify-between"><span class="muted">Subtotal</span><b>{{ money($b->subtotal) }}</b></div>
                <div class="flex justify-between"><span class="muted">Tax</span><b>{{ money($b->tax) }}</b></div>
                <div class="flex justify-between text-base"><span>Total</span><b>{{ money($b->total) }}</b></div>
                <div class="flex justify-between"><span class="muted">Platform fee</span><b>{{ money($b->platform_fee) }}</b></div>
                <div class="flex justify-between"><span class="muted">Walker earning</span><b>{{ money($b->walker_earning) }}</b></div>
                @if($b->status === 'completed')
                    <form method="POST" action="{{ route('admin.bookings.payout', $b) }}" class="pt-2">@csrf<button class="btn btn-sm w-full {{ $b->walker_paid_out ? 'btn-white' : 'btn-mint' }}">{{ $b->walker_paid_out ? 'Mark payout as pending' : '✔ Mark walker as paid' }}</button></form>
                @endif
            </div>

            @if(in_array($b->status, ['searching', 'accepted']))
                <form method="POST" action="{{ route('admin.bookings.assign', $b) }}" class="card p-5 space-y-2">
                    @csrf
                    <h2 class="text-lg font-bold">Assign walker</h2>
                    <select name="walker_id" class="input" required>
                        <option value="">Free walkers for this slot ({{ $candidates->count() }})</option>
                        @foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->displayName() }} · ★{{ number_format($c->rating_avg, 1) }} {{ $c->walkerProfile->is_online ? '🟢' : '' }}</option>@endforeach
                    </select>
                    <button class="btn btn-sm w-full">Assign</button>
                </form>
            @endif
            @if(in_array($b->status, ['accepted', 'ongoing']))
                <form method="POST" action="{{ route('admin.bookings.status', $b) }}" class="card p-5 flex gap-2">@csrf
                    @if($b->status === 'accepted')<button name="status" value="ongoing" class="btn btn-white btn-sm flex-1">Mark started</button>@endif
                    <button name="status" value="completed" class="btn btn-white btn-sm flex-1">Mark completed</button>
                </form>
            @endif
            @if($b->status !== 'cancelled')
                <form method="POST" action="{{ route('admin.bookings.cancel', $b) }}" class="card p-5 space-y-2" onsubmit="return confirm('Cancel this booking?')">
                    @csrf
                    <h2 class="text-lg font-bold">Cancel / refund</h2>
                    <input name="reason" class="input" placeholder="Reason (sent to users)" required maxlength="255">
                    @if($b->payment_status === 'paid')
                        <label class="label !mt-2" for="refund">Refund amount (blank = full {{ money($b->total) }})</label>
                        <input id="refund" name="refund" type="number" step="0.01" min="0" max="{{ $b->total }}" class="input">
                    @endif
                    <button class="btn btn-ink btn-sm w-full">Cancel booking</button>
                </form>
            @endif
        </aside>
    </div>
</x-layouts.admin>
