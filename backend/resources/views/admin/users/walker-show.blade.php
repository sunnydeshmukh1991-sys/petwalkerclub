<x-layouts.admin :title="$u->displayName()">
    <div class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5 items-start">
        <div class="space-y-5">
            <div class="card p-5 flex flex-wrap items-center gap-4">
                <x-avatar :user="$u" :size="80" />
                <div class="flex-1">
                    <h2 class="text-2xl font-bold">{{ $u->displayName() }}</h2>
                    <p class="muted">+91 {{ $u->phone }} · {{ $u->email ?: 'no email' }}</p>
                    <div class="flex gap-2 mt-1 flex-wrap"><span class="pill pill-{{ $p->kyc_status }}">KYC {{ $p->kyc_status }}</span><span class="pill pill-{{ $u->status }}">{{ $u->status }}</span><x-stars :value="$u->rating_avg" :count="$u->rating_count" /></div>
                </div>
                @include('admin.users._ban', ['u' => $u])
            </div>
            @if($u->ban_reason)<div class="card-flat bg-pink! text-ink p-3">Ban reason: {{ $u->ban_reason }}</div>@endif

            <div class="card p-5 grid sm:grid-cols-2 gap-4 text-sm">
                <div><p class="muted">Date of birth</p><b>{{ $p->dob?->format('d M Y') ?? '—' }} @if($p->dob)({{ $p->dob->age }} yrs)@endif</b></div>
                <div><p class="muted">Gender</p><b>{{ ucfirst($p->gender ?? '—') }}</b></div>
                <div><p class="muted">Experience</p><b>{{ $p->experience_years }} years</b></div>
                <div><p class="muted">UPI</p><b>{{ $p->upi_id ?: '—' }}</b></div>
                <div class="sm:col-span-2"><p class="muted">Address</p><b>{{ $p->address ?: '—' }}</b></div>
                <div class="sm:col-span-2"><p class="muted">Bio</p><p>{{ $p->bio ?: '—' }}</p></div>
                <div><p class="muted">Areas</p><b>{{ $u->areas->map->label()->implode(', ') ?: '—' }}</b></div>
                <div><p class="muted">Pet types</p><b>{{ $u->petTypes->map(fn ($t) => $t->emoji.' '.$t->name)->implode(', ') ?: '—' }}</b></div>
            </div>

            <div class="card p-5">
                <h2 class="text-lg font-bold mb-3">KYC documents</h2>
                <p class="text-sm mb-3"><b>{{ str_replace('_', ' ', ucfirst($p->id_type ?? '—')) }}</b> · {{ $p->id_number ?: '—' }} · submitted {{ $p->kyc_submitted_at ? local_time($p->kyc_submitted_at) : '—' }}</p>
                <div class="grid sm:grid-cols-3 gap-3" x-data="{ big: null }">
                    @foreach(['id_front' => 'ID front', 'id_back' => 'ID back', 'selfie' => 'Selfie'] as $f => $l)
                        <div class="card-flat p-2 text-center">
                            @if($p->$f)
                                <img src="{{ route('admin.walkers.doc', [$u, $f]) }}" alt="{{ $l }}" class="w-full h-40 object-cover rounded-xl cursor-zoom-in" @click="big = $el.src">
                            @else
                                <div class="h-40 grid place-items-center muted">Not uploaded</div>
                            @endif
                            <b class="text-sm">{{ $l }}</b>
                        </div>
                    @endforeach
                    <div x-show="big" x-cloak @click="big = null" class="fixed inset-0 z-[60] bg-black/80 grid place-items-center p-6 cursor-zoom-out"><img :src="big" class="max-h-full max-w-full rounded-2xl border-4 border-white" alt=""></div>
                </div>
            </div>

            <div class="card p-5">
                <h2 class="text-lg font-bold mb-2">Recent walks</h2>
                <table class="table"><thead><tr><th>Code</th><th>Start</th><th>Owner</th><th>Status</th><th>Earned</th></tr></thead><tbody>
                    @forelse($bookings as $b)
                        <tr><td><a class="underline font-bold" href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a></td><td>{{ local_time($b->start_at, 'd M h:i A') }}</td><td>{{ $b->owner->displayName() }}</td><td><x-status :b="$b" /></td><td>{{ money($b->walker_earning) }}</td></tr>
                    @empty <tr><td colspan="5" class="muted">No walks yet.</td></tr> @endforelse
                </tbody></table>
            </div>
        </div>
        <aside class="space-y-5">
            @if($p->kyc_status !== 'incomplete')
                <div class="card p-5 space-y-3" x-data="{ r: false }">
                    <h2 class="text-lg font-bold">KYC decision</h2>
                    @if($p->kyc_note)<p class="text-sm muted">Last note: {{ $p->kyc_note }}</p>@endif
                    @if($p->kyc_status !== 'approved')
                        <form method="POST" action="{{ route('admin.walkers.kyc', $u) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-mint w-full">✔ Approve walker</button></form>
                    @endif
                    <button type="button" class="btn btn-white w-full" @click="r = !r">{{ $p->kyc_status === 'approved' ? 'Revoke approval' : '✕ Reject' }}</button>
                    <form method="POST" action="{{ route('admin.walkers.kyc', $u) }}" x-show="r" x-collapse x-cloak class="space-y-2">@csrf
                        <input type="hidden" name="decision" value="rejected">
                        <textarea name="note" class="input" placeholder="Reason, e.g. 'ID photo is blurry'" required maxlength="255"></textarea>
                        <button class="btn btn-ink w-full">Send rejection</button>
                    </form>
                </div>
            @endif
            <div class="card p-5 space-y-2">
                <div class="flex justify-between"><span class="muted">Total earned</span><b>{{ money($earned) }}</b></div>
                <div class="flex justify-between"><span class="muted">Unpaid</span><b class="text-coral">{{ money($unpaid) }}</b></div>
                <a href="{{ route('admin.bookings', ['q' => $u->phone, 'status' => 'completed']) }}" class="btn btn-white btn-sm w-full mt-2">See completed walks</a>
            </div>
            <div class="card p-5">
                <h2 class="text-lg font-bold mb-2">Reviews</h2>
                @forelse($ratings as $r)<p class="text-sm mb-2"><span class="text-coral">{{ str_repeat('★', $r->stars) }}</span> {{ $r->comment }} <span class="muted">— {{ $r->from->displayName() }}</span></p>@empty<p class="muted text-sm">No reviews.</p>@endforelse
            </div>
        </aside>
    </div>
</x-layouts.admin>
