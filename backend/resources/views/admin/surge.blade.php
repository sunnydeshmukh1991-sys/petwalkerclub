@php($dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'])
<x-layouts.admin title="Price surge">
    <div x-data="{ e: null }">
        <div class="card-flat p-4 mb-4 bg-sun! text-ink">⚡ Surge rules multiply the price when they match a booking's start time. If several rules match, the <b>highest</b> multiplier is used (they don't stack).</div>
        <div class="flex justify-end mb-4"><button class="btn" @click="e = { id: null, name: '', area_id: '', days: [], start_time: '', end_time: '', date_from: '', date_to: '', instant_only: false, multiplier: 1.2, is_active: true }">＋ New rule</button></div>
        <div class="card-flat overflow-x-auto">
            <table class="table">
                <thead><tr><th>Rule</th><th>Multiplier</th><th>Area</th><th>Days</th><th>Time</th><th>Dates</th><th>Instant only</th><th>Active</th><th></th></tr></thead>
                <tbody>
                @forelse($items as $s)
                    <tr>
                        <td class="font-bold">{{ $s->name }}</td><td><span class="pill bg-coral text-white">×{{ $s->multiplier }}</span></td>
                        <td>{{ $s->area?->name ?? 'All areas' }}</td><td>{{ $s->describeDays() }}</td>
                        <td>{{ $s->start_time ? substr($s->start_time, 0, 5).'–'.substr($s->end_time, 0, 5) : 'All day' }}</td>
                        <td>{{ $s->date_from ? $s->date_from->format('d M').' → '.($s->date_to?->format('d M') ?? '∞') : 'Always' }}</td>
                        <td>{{ $s->instant_only ? '⚡ Yes' : 'No' }}</td>
                        <td><form method="POST" action="{{ route('admin.surge.toggle', $s) }}">@csrf<button class="toggle {{ $s->is_active ? 'on' : '' }}" aria-label="Toggle"></button></form></td>
                        <td class="whitespace-nowrap">
                            <button class="btn btn-white btn-sm" @click="e = @js(array_merge($s->only(['id', 'name', 'area_id', 'multiplier', 'instant_only', 'is_active']), ['days' => array_map('strval', $s->days ?? []), 'start_time' => $s->start_time ? substr($s->start_time, 0, 5) : '', 'end_time' => $s->end_time ? substr($s->end_time, 0, 5) : '', 'date_from' => $s->date_from?->format('Y-m-d') ?? '', 'date_to' => $s->date_to?->format('Y-m-d') ?? '']))">Edit</button>
                            <form method="POST" action="{{ route('admin.surge.delete', $s) }}" class="inline" onsubmit="return confirm('Delete rule?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">🗑</button></form>
                        </td>
                    </tr>
                @empty <tr><td colspan="9" class="text-center muted py-10">No surge rules. Prices are normal all the time.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
        <div x-show="e" x-cloak class="fixed inset-0 z-[60] bg-black/50 grid place-items-center p-4 overflow-y-auto" @keydown.escape.window="e = null">
            <template x-if="e"><form method="POST" :action="'{{ url('admin/surge') }}' + (e?.id ? '/' + e.id : '')" class="card p-6 w-full max-w-lg space-y-3 pop-in my-8" @click.outside="e = null">
                @csrf
                <h2 class="text-2xl font-bold" x-text="e?.id ? 'Edit surge rule' : 'New surge rule'"></h2>
                <div class="grid grid-cols-[minmax(0,1fr)_120px] gap-3">
                    <div><label class="label">Name</label><input name="name" class="input" x-model="e.name" placeholder="Evening rush" required></div>
                    <div><label class="label">Multiplier</label><input name="multiplier" type="number" step="0.05" min="1" max="5" class="input" x-model="e.multiplier" required></div>
                </div>
                <div><label class="label">Area</label><select name="area_id" class="input" x-model="e.area_id"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                <div><span class="label">Days (none = every day)</span><div class="flex flex-wrap gap-1.5">
                    @foreach($dayNames as $i => $d)<label><input type="checkbox" name="days[]" value="{{ $i }}" class="sr-only" x-model="e.days"><span class="chip !px-3">{{ $d }}</span></label>@endforeach
                </div></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">From time</label><input name="start_time" type="time" class="input" x-model="e.start_time"></div>
                    <div><label class="label">To time</label><input name="end_time" type="time" class="input" x-model="e.end_time"></div>
                    <div><label class="label">From date</label><input name="date_from" type="date" class="input" x-model="e.date_from"></div>
                    <div><label class="label">To date</label><input name="date_to" type="date" class="input" x-model="e.date_to"></div>
                </div>
                <label class="flex items-center gap-2 font-bold"><input type="checkbox" name="instant_only" value="1" class="size-5 accent-coral" x-model="e.instant_only"> Only for instant bookings</label>
                <label class="flex items-center gap-2 font-bold"><input type="checkbox" name="is_active" value="1" class="size-5 accent-coral" x-model="e.is_active"> Active</label>
                <div class="flex gap-2"><button class="btn flex-1">Save rule</button><button type="button" class="btn btn-white" @click="e = null">Cancel</button></div>
            </form></template>
        </div>
    </div>
</x-layouts.admin>
