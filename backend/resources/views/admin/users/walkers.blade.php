<x-layouts.admin title="Walkers">
    <form class="card-flat p-4 flex flex-wrap gap-3 mb-5">
        <input name="q" value="{{ request('q') }}" class="input flex-1 min-w-[200px]" placeholder="Search name, phone, email">
        <select name="kyc" class="input !w-auto"><option value="">Any KYC</option>@foreach(['pending', 'approved', 'rejected', 'incomplete'] as $k)<option value="{{ $k }}" @selected(request('kyc') === $k)>{{ ucfirst($k) }}</option>@endforeach</select>
        <select name="area_id" class="input !w-auto"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(request('area_id') == $a->id)>{{ $a->name }}</option>@endforeach</select>
        <select name="status" class="input !w-auto"><option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="banned" @selected(request('status') === 'banned')>Banned</option></select>
        <button class="btn">Filter</button>
    </form>
    <div class="card-flat overflow-x-auto">
        <table class="table">
            <thead><tr><th>Walker</th><th>Phone</th><th>KYC</th><th>Areas</th><th>Walks</th><th>Rating</th><th>Online</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td><a href="{{ route('admin.walkers.show', $u) }}" class="flex items-center gap-2 font-bold underline"><x-avatar :user="$u" :size="34" />{{ $u->displayName() }}</a></td>
                    <td>{{ $u->phone }}</td>
                    <td><span class="pill pill-{{ $u->walkerProfile?->kyc_status }}">{{ ucfirst($u->walkerProfile?->kyc_status ?? 'incomplete') }}</span></td>
                    <td class="max-w-48 truncate">{{ $u->areas->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td>{{ $u->walks_count }}</td>
                    <td><x-stars :value="$u->rating_avg" :count="$u->rating_count" /></td>
                    <td>{{ $u->walkerProfile?->is_online ? '🟢' : '⚪' }}</td>
                    <td><span class="pill pill-{{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
                    <td><a href="{{ route('admin.walkers.show', $u) }}" class="btn btn-sm {{ $u->walkerProfile?->kyc_status === 'pending' ? '' : 'btn-white' }}">{{ $u->walkerProfile?->kyc_status === 'pending' ? 'Review' : 'View' }}</a></td>
                </tr>
            @empty <tr><td colspan="9" class="text-center muted py-10">No walkers found.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
