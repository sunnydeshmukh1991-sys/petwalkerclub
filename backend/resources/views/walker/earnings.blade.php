<x-layouts.app title="Earnings" role="walker">
    <h1 class="text-3xl font-bold mb-5">Earnings 💰</h1>
    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="card bg-mint! text-white p-5"><p class="font-bold">Total earned</p><b class="stat">{{ money($total) }}</b></div>
        <div class="card bg-sun! text-ink p-5"><p class="font-bold">Pending payout</p><b class="stat">{{ money($pending) }}</b><p class="text-xs mt-1">Paid to {{ auth()->user()->walkerProfile->upi_id ?: 'your UPI (add it in Profile)' }}</p></div>
    </div>
    @if($rows->isEmpty())
        <x-empty emoji="🪙" title="No earnings yet" text="Complete walks to start earning." />
    @else
        <div class="card-flat overflow-x-auto">
            <table class="table">
                <thead><tr><th>Date</th><th>Walk</th><th>Hours</th><th>Earned</th><th>Payout</th></tr></thead>
                <tbody>
                @foreach($rows as $r)
                    <tr><td>{{ local_time($r->completed_at, 'd M Y') }}</td><td><a class="underline" href="{{ route('walker.jobs.show', $r) }}">{{ $r->pet->name }} · {{ $r->code }}</a></td><td>{{ $r->hours }}</td><td class="font-bold">{{ money($r->walker_earning) }}</td><td><span class="pill {{ $r->walker_paid_out ? 'pill-completed' : 'pill-pending' }}">{{ $r->walker_paid_out ? 'Paid' : 'Pending' }}</span></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif
</x-layouts.app>
