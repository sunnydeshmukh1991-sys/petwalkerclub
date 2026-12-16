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
    </div>
</x-layouts.admin>
