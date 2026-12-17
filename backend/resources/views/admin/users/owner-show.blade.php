<x-layouts.admin :title="$u->displayName()">
    <div class="card p-5 flex flex-wrap items-center gap-4 mb-5">
        <x-avatar :user="$u" :size="72" />
        <div class="flex-1"><h2 class="text-2xl font-bold">{{ $u->displayName() }}</h2><p class="muted">+91 {{ $u->phone }} · {{ $u->email ?: 'no email' }} · joined {{ local_time($u->created_at, 'd M Y') }}</p>
            <div class="flex gap-2 mt-1"><span class="pill pill-{{ $u->status }}">{{ $u->status }}</span><x-stars :value="$u->rating_avg" :count="$u->rating_count" /><span class="pill">Spent {{ money($spent) }}</span></div></div>
        @include('admin.users._ban', ['u' => $u])
    </div>
    @if($u->ban_reason)<div class="card-flat bg-pink! text-ink p-3 mb-5">Ban reason: {{ $u->ban_reason }}</div>@endif
    <div class="grid xl:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">
        <div class="card p-5">
            <h2 class="text-lg font-bold mb-2">Bookings</h2>
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Code</th><th>Start</th><th>Pet</th><th>Walker</th><th>Total</th><th>Status</th></tr></thead><tbody>
                @forelse($bookings as $b)
                    <tr><td><a class="underline font-bold" href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a></td><td>{{ local_time($b->start_at, 'd M h:i A') }}</td><td>{{ $b->pet->name }}</td><td>{{ $b->walker?->displayName() ?? '—' }}</td><td>{{ money($b->total) }}</td><td><x-status :b="$b" /></td></tr>
                @empty <tr><td colspan="6" class="muted">No bookings.</td></tr> @endforelse
            </tbody></table></div>
        </div>
        <aside class="space-y-5">
            <div class="card p-5"><h2 class="text-lg font-bold mb-2">Pets</h2>
                @forelse($u->pets as $p)<p class="mb-1">{{ $p->petType->emoji }} <b>{{ $p->name }}</b> <span class="muted">{{ $p->breed }} · {{ $p->size }}{{ $p->ageLabel() ? ' · '.$p->ageLabel() : '' }}</span> @if($p->hasVaccine())<a class="underline font-bold text-sm" target="_blank" href="{{ route('admin.pets.vaccine', $p) }}">💉 Vaccine cert</a>@else<span class="text-sm font-bold text-coral">No vaccine cert</span>@endif</p>@empty<p class="muted">No pets.</p>@endforelse
            </div>
            <div class="card p-5"><h2 class="text-lg font-bold mb-2">Reviews from walkers</h2>
                @forelse($ratings as $r)<p class="text-sm mb-2"><span class="text-coral">{{ str_repeat('★', $r->stars) }}</span> {{ $r->comment }} <span class="muted">— {{ $r->from->displayName() }}</span></p>@empty<p class="muted text-sm">No reviews.</p>@endforelse
            </div>
        </aside>
    </div>
</x-layouts.admin>
