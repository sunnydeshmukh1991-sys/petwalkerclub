<x-layouts.admin title="System update">
    <div class="grid lg:grid-cols-2 gap-5 items-start">
        <div class="card p-6 space-y-4">
            <h2 class="text-2xl font-bold">🛠️ Database updates</h2>
            @if($error)
                <p class="font-bold text-coral">Could not read update status: {{ $error }}</p>
            @elseif($pending)
                <p class="font-bold text-coral">{{ count($pending) }} update{{ count($pending) > 1 ? 's' : '' }} waiting:</p>
                <ul class="text-sm font-mono list-disc pl-5">@foreach($pending as $p)<li>{{ $p }}</li>@endforeach</ul>
            @else
                <p class="font-bold text-mint">✅ Database is up to date ({{ $total }} updates applied).</p>
            @endif
            <form method="POST" action="{{ route('admin.system.update') }}">@csrf<button class="btn w-full">Run updates now</button></form>
            <p class="muted text-sm">Safe to press any time. Press it after every new upload of the update zip.</p>
            @if(session('migrate_output'))<pre class="text-xs bg-[var(--soft)] p-3 rounded-xl overflow-x-auto">{{ session('migrate_output') }}</pre>@endif
        </div>
        <div class="card p-6">
            <h2 class="text-2xl font-bold mb-3">🩺 Health check</h2>
            <ul class="space-y-2">
                @foreach($checks as [$label, $ok])
                    <li class="flex items-center gap-2"><span>{{ $ok ? '✅' : '⚠️' }}</span><span class="{{ $ok ? '' : 'font-bold text-coral' }}">{{ $label }}</span></li>
                @endforeach
            </ul>
        </div>
        <div class="card p-6 space-y-3 lg:col-span-2" x-data="{ copied: false }">
            <h2 class="text-2xl font-bold">⏰ Cron (auto-cancel & refund unaccepted bookings)</h2>
            <p class="{{ $cronOk ? 'font-bold text-mint' : 'font-bold text-coral' }}">{{ $cronOk ? '✅ Cron is running.' : '⚠️ Cron is not running yet.' }}</p>
            <p class="muted text-sm">If cPanel Cron Jobs doesn't work, use a free pinger instead: create an account at <b>cron-job.org</b> → Create cronjob → paste this URL → schedule <b>every 1 minute</b> → Save.</p>
            <div class="flex gap-2">
                <input class="input font-mono text-xs flex-1" readonly value="{{ $cronUrl }}" x-ref="u" @focus="$el.select()">
                <button type="button" class="btn btn-sm" @click="navigator.clipboard.writeText($refs.u.value); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied ✅' : 'Copy'"></button>
            </div>
            <p class="muted text-sm">Or in cPanel Cron Jobs (every minute): <code class="text-xs">/usr/local/bin/php {{ base_path('artisan') }} schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code></p>
            <p class="muted text-xs">Keep this link private. The site also does a light backup check on normal page visits.</p>
            <form method="POST" action="{{ route('admin.system.cron-token') }}" onsubmit="return confirm('Create a new link? The old one stops working.')">@csrf<button class="underline muted text-sm">Create a new secret link</button></form>
        </div>
    </div>
</x-layouts.admin>
