<x-layouts.admin title="Dashboard">
    @php($pending = \App\Http\Controllers\Admin\SettingsController::pendingMigrations())
    @if($pending)
        <form method="POST" action="{{ route('admin.system.update') }}" class="card-flat bg-coral! text-white p-4 mb-5 flex flex-wrap items-center gap-3">@csrf<span class="text-2xl">🛠️</span><b class="flex-1">New version uploaded: {{ count($pending) }} database update{{ count($pending) > 1 ? 's' : '' }} pending</b><button class="btn btn-white btn-sm">Run updates now</button></form>
    @endif
    @if($kpi['kyc_pending'])
        <a href="{{ route('admin.walkers', ['kyc' => 'pending']) }}" class="card-flat bg-sun! text-ink p-4 mb-5 flex items-center gap-3 card-hover"><span class="text-2xl">🪪</span><b class="flex-1">{{ $kpi['kyc_pending'] }} walker KYC{{ $kpi['kyc_pending'] > 1 ? 's' : '' }} waiting for review</b>→</a>
    @endif
    @if(\App\Services\OtpService::testMode())
        <a href="{{ route('admin.settings', 'msg91') }}" class="card-flat bg-pink! text-ink p-4 mb-5 flex items-center gap-3"><span class="text-2xl">⚠️</span><b class="flex-1">OTP test mode is ON (code 123456 works for everyone). Add MSG91 keys and turn it off before launch.</b>→</a>
    @endif
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach([
            ['Revenue today', money($kpi['revenue_today']), '💸', 'bg-mint! text-white'],
            ['Revenue this month', money($kpi['revenue_month']), '📈', ''],
            ['Commission (month)', money($kpi['commission_month']), '🏦', ''],
            ['Live bookings · '.$kpi['searching'].' searching', $kpi['live'], '⚡', 'bg-sun! text-ink'],
            ['Pet owners', $kpi['owners'], '🐶', ''],
            ['Approved walkers', $kpi['walkers'], '🦮', ''],
            ['Walkers online', $kpi['online'], '🟢', '', route('admin.walkers.live')],
            ['KYC pending', $kpi['kyc_pending'], '🪪', $kpi['kyc_pending'] ? 'bg-pink! text-ink' : ''],
        ] as $i => $k)
            @php([$l, $v, $e, $c] = $k)
            <div class="card p-5 pop-in relative {{ $c }} {{ isset($k[4]) ? 'card-hover' : '' }}" style="animation-delay:{{ $i * .04 }}s"><div class="flex justify-between"><p class="font-bold text-sm opacity-80">{{ $l }}</p><span class="text-xl">{{ $e }}</span></div><b class="stat block mt-2">{{ $v }}</b>@isset($k[4])<a href="{{ $k[4] }}" class="text-xs font-bold underline after:absolute after:inset-0">See live map →</a>@endisset</div>
        @endforeach
    </div>

    <div class="grid xl:grid-cols-[1.3fr_1fr] gap-5 mt-6">
        <div class="card p-5">
            <h2 class="text-xl font-bold mb-4">Paid revenue · last 14 days</h2>
            @php($max = max(1, $chart->max('v')))
            <div class="flex items-end gap-1.5 h-48">
                @foreach($chart as $c)
                    <div class="flex-1 flex flex-col items-center gap-1 group h-full justify-end">
                        <span class="text-[10px] font-bold opacity-0 group-hover:opacity-100 transition whitespace-nowrap">{{ money($c['v']) }}</span>
                        <div class="w-full rounded-t-lg border-2 border-[var(--line)] bg-coral group-hover:bg-sun transition" style="height: {{ max(3, $c['v'] / $max * 100) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-1.5 mt-1">@foreach($chart as $i => $c)<span class="flex-1 text-center text-[10px] muted">{{ $i % 2 ? '' : $c['d'] }}</span>@endforeach</div>
        </div>
        <div class="card p-5">
            <div class="flex justify-between items-center mb-3"><h2 class="text-xl font-bold">Latest bookings</h2><a href="{{ route('admin.bookings') }}" class="underline font-bold text-sm">All →</a></div>
            <div class="divide-line">
                @forelse($latest as $b)
                    <a href="{{ route('admin.bookings.show', $b) }}" class="flex items-center gap-3 py-2.5 hover:translate-x-1 transition">
                        <span class="text-xl">{{ $b->petType->emoji ?? '🐾' }}</span>
                        <span class="flex-1 min-w-0"><b class="font-display">{{ $b->code }}</b> <span class="muted text-sm">{{ $b->owner->displayName() }} · {{ $b->area->name }}</span></span>
                        <x-status :b="$b" />
                    </a>
                @empty <p class="muted">No bookings yet.</p> @endforelse
            </div>
        </div>
    </div>
</x-layouts.admin>
