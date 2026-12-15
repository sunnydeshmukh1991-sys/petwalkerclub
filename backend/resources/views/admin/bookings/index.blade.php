<x-layouts.admin title="Bookings">
    <x-slot:actions><a href="{{ route('admin.reports.export', request()->query()) }}" class="btn btn-white btn-sm hidden sm:inline-flex">⬇ CSV</a></x-slot:actions>
    <form class="card-flat p-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-5">
        <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="Search code, name, phone">
        <select name="status" class="input"><option value="">All statuses</option>@foreach(\App\Models\Booking::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
        <select name="payment_status" class="input"><option value="">Any payment</option>@foreach(['unpaid', 'paid', 'refunded', 'failed'] as $s)<option value="{{ $s }}" @selected(request('payment_status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
        <select name="area_id" class="input"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(request('area_id') == $a->id)>{{ $a->name }}</option>@endforeach</select>
        <select name="type" class="input"><option value="">Instant + scheduled</option><option value="instant" @selected(request('type') === 'instant')>Instant</option><option value="scheduled" @selected(request('type') === 'scheduled')>Scheduled</option></select>
        <input type="date" name="from" value="{{ request('from') }}" class="input" title="Start from">
        <input type="date" name="to" value="{{ request('to') }}" class="input" title="Start to">
        <div class="flex gap-2 lg:col-span-2"><button class="btn flex-1">Filter</button><a href="{{ route('admin.bookings') }}" class="btn btn-white">Reset</a></div>
    </form>
    <div class="card-flat overflow-x-auto">
        <table class="table">
            <thead><tr><th>Code</th><th>Start</th><th>Pet</th><th>Owner</th><th>Walker</th><th>Area</th><th>Total</th><th>Status</th><th>Payment</th></tr></thead>
            <tbody>
            @forelse($bookings as $b)
                <tr class="cursor-pointer" onclick="location.href='{{ route('admin.bookings.show', $b) }}'">
                    <td><a href="{{ route('admin.bookings.show', $b) }}" class="font-display font-bold underline">{{ $b->code }}</a>@if($b->type === 'instant') ⚡@endif</td>
                    <td class="whitespace-nowrap">{{ local_time($b->start_at, 'd M, h:i A') }}<br><span class="muted text-xs">{{ $b->hours }}h</span></td>
                    <td>{{ $b->petType->emoji ?? '' }} {{ $b->pet->name }}</td>
                    <td>{{ $b->owner->displayName() }}<br><span class="muted text-xs">{{ $b->owner->phone }}</span></td>
                    <td>{{ $b->walker?->displayName() ?? '—' }}</td>
                    <td>{{ $b->area->name }}</td>
                    <td class="font-bold whitespace-nowrap">{{ money($b->total) }}@if($b->surge_multiplier > 1)<br><span class="text-xs text-coral">×{{ $b->surge_multiplier }}</span>@endif</td>
                    <td><x-status :b="$b" /></td>
                    <td><span class="pill">{{ ucfirst($b->payment_status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center muted py-10">No bookings match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
</x-layouts.admin>
