<x-layouts.admin title="Pet owners">
    <form class="card-flat p-4 flex flex-wrap gap-3 mb-5">
        <input name="q" value="{{ request('q') }}" class="input flex-1 min-w-[200px]" placeholder="Search name, phone, email">
        <select name="status" class="input !w-auto"><option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="banned" @selected(request('status') === 'banned')>Banned</option></select>
        <button class="btn">Search</button>
    </form>
    <div class="card-flat overflow-x-auto">
        <table class="table">
            <thead><tr><th>Owner</th><th>Phone</th><th>Pets</th><th>Bookings</th><th>Rating</th><th>Joined</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td><a href="{{ route('admin.owners.show', $u) }}" class="flex items-center gap-2 font-bold underline"><x-avatar :user="$u" :size="34" />{{ $u->displayName() }}</a></td>
                    <td>{{ $u->phone }}</td><td>{{ $u->pets_count }}</td><td>{{ $u->owner_bookings_count }}</td>
                    <td><x-stars :value="$u->rating_avg" :count="$u->rating_count" /></td>
                    <td>{{ local_time($u->created_at, 'd M Y') }}</td>
                    <td><span class="pill pill-{{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
                    <td>@include('admin.users._ban', ['u' => $u])</td>
                </tr>
            @empty <tr><td colspan="8" class="text-center muted py-10">No owners yet.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
