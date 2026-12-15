<x-layouts.admin title="Reports">
    <x-slot:actions><a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-white btn-sm">⬇ Export CSV</a></x-slot:actions>
    <form class="card-flat p-4 flex flex-wrap gap-3 items-end mb-5">
        <div><label class="label">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="input"></div>
        <button class="btn">Apply</button>
        <div class="flex gap-2 flex-wrap">
            @foreach(['7 days' => 6, '30 days' => 29, '90 days' => 89] as $l => $d)<a class="chip" href="?from={{ now()->subDays($d)->toDateString() }}&to={{ now()->toDateString() }}">{{ $l }}</a>@endforeach
            <a class="chip" href="?from={{ now()->startOfMonth()->toDateString() }}&to={{ now()->toDateString() }}">This month</a>
        </div>
    </form>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['Gross bookings value', money($summary['gmv']), 'bg-mint! text-white'], ['Platform commission', money($summary['commission']), 'bg-sun! text-ink'],
            ['Walker earnings', money($summary['walker_earnings']), ''], ['Walk hours', $summary['hours'], ''],
            ['Bookings', $summary['bookings'], ''], ['Paid', $summary['paid'], ''], ['Completed', $summary['completed'], ''], ['Cancelled', $summary['cancelled'].' ('.$summary['refunded'].' refunded)', ''],
            ['New owners', $summary['new_owners'], ''], ['New walkers', $summary['new_walkers'], ''], ['Instant share', $summary['instant_share'].'%', ''],
            ['Completion rate', $summary['paid'] ? round($summary['completed'] * 100 / $summary['paid']).'%' : '—', ''],
        ] as [$l, $v, $c])
            <div class="card p-4 {{ $c }}"><p class="text-sm font-bold opacity-80">{{ $l }}</p><b class="stat block mt-1">{{ $v }}</b></div>
        @endforeach
    </div>

    <div class="card p-5 mt-5">
        <h2 class="text-xl font-bold mb-4">Daily bookings & paid revenue</h2>
        @php($maxR = max(1, collect($series)->max('revenue')))
        @php($maxB = max(1, collect($series)->max('bookings')))
        <div class="overflow-x-auto"><div class="flex items-end gap-1 h-56" style="min-width: {{ count($series) * 22 }}px">
            @foreach($series as $s)
                <div class="flex-1 h-full flex flex-col justify-end items-center group relative">
                    <div class="absolute -top-1 left-1/2 -translate-x-1/2 card-flat !rounded-xl px-2 py-1 text-xs whitespace-nowrap opacity-0 group-hover:opacity-100 pointer-events-none z-10">{{ $s['d'] }}: {{ $s['bookings'] }} bookings · {{ money($s['revenue']) }}</div>
                    <div class="w-full flex items-end gap-px h-full">
                        <div class="flex-1 rounded-t bg-coral border border-[var(--line)]" style="height: {{ max(1, $s['revenue'] / $maxR * 100) }}%"></div>
                        <div class="flex-1 rounded-t bg-sky border border-[var(--line)]" style="height: {{ max(1, $s['bookings'] / $maxB * 100) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div></div>
        <div class="flex gap-4 mt-3 text-sm"><span><span class="inline-block size-3 bg-coral rounded-sm border border-[var(--line)]"></span> Revenue</span><span><span class="inline-block size-3 bg-sky rounded-sm border border-[var(--line)]"></span> Bookings</span></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-5 mt-5">
        <div class="card p-5">
            <h2 class="text-xl font-bold mb-3">By area</h2>
            <table class="table"><thead><tr><th>Area</th><th>Bookings</th><th>Revenue</th></tr></thead><tbody>
                @forelse($byArea->where('n', '>', 0) as $a)<tr><td>📍 {{ $a->name }}</td><td>{{ $a->n }}</td><td>{{ money($a->rev ?? 0) }}</td></tr>@empty<tr><td colspan="3" class="muted">No data.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="card p-5">
            <h2 class="text-xl font-bold mb-3">Top walkers</h2>
            <table class="table"><thead><tr><th>Walker</th><th>Walks</th><th>Earned</th><th>Rating</th></tr></thead><tbody>
                @forelse($topWalkers as $w)<tr><td><a class="underline" href="{{ route('admin.walkers.show', $w) }}">{{ $w->displayName() }}</a></td><td>{{ $w->n }}</td><td>{{ money($w->earn ?? 0) }}</td><td><x-stars :value="$w->rating_avg" /></td></tr>@empty<tr><td colspan="4" class="muted">No completed walks.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="card p-5">
            <h2 class="text-xl font-bold mb-3">By pet type</h2>
            @php($totalPT = max(1, $byPetType->sum('n')))
            @forelse($byPetType as $p)
                <div class="mb-2"><div class="flex justify-between text-sm font-bold"><span>{{ $p->emoji }} {{ $p->name }}</span><span>{{ $p->n }}</span></div><div class="h-3 rounded-full bg-[var(--soft)] border-2 border-[var(--line)] overflow-hidden"><div class="h-full bg-lilac" style="width: {{ $p->n / $totalPT * 100 }}%"></div></div></div>
            @empty <p class="muted">No data.</p> @endforelse
        </div>
        <div class="card p-5">
            <h2 class="text-xl font-bold mb-3">Busiest start hours</h2>
            @php($maxH = max(1, $byHour->max() ?? 1))
            <div class="flex items-end gap-0.5 h-32">
                @for($h = 0; $h < 24; $h++)
                    <div class="flex-1 rounded-t bg-coral/80 border border-[var(--line)]" style="height: {{ max(2, ($byHour[$h] ?? 0) / $maxH * 100) }}%" title="{{ $h }}:00 · {{ $byHour[$h] ?? 0 }}"></div>
                @endfor
            </div>
            <div class="flex justify-between text-[10px] muted mt-1"><span>12am</span><span>6am</span><span>12pm</span><span>6pm</span><span>11pm</span></div>
            <p class="text-xs muted mt-2">Tip: add surge rules for your busiest hours.</p>
        </div>
    </div>
</x-layouts.admin>
