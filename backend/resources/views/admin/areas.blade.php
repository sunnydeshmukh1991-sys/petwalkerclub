<x-layouts.admin title="Areas">
    <div x-data="{ e: null, blank: { id: null, name: '', city: '', pincode: '', lat: '', lng: '', radius_km: 5, hourly_rate: '', is_active: true } }">
        <div class="flex justify-between items-center mb-4 gap-3 flex-wrap"><p class="muted">Areas where you operate. Set a custom hourly price per area, or leave it blank to use the default ({{ money(\App\Services\Settings::num('default_hourly_rate')) }}/h).</p><button class="btn" @click="e = { ...blank }">＋ Add area</button></div>
        <div class="card-flat overflow-x-auto">
            <table class="table">
                <thead><tr><th>Area</th><th>City</th><th>Pincode</th><th>Price/h</th><th>Radius</th><th>Walkers</th><th>Active</th><th></th></tr></thead>
                <tbody>
                @forelse($items as $a)
                    <tr>
                        <td class="font-bold">📍 {{ $a->name }}</td><td>{{ $a->city }}</td><td>{{ $a->pincode ?: '—' }}</td>
                        <td>{{ $a->hourly_rate ? money($a->hourly_rate) : 'Default' }}</td><td>{{ $a->radius_km }} km</td><td>{{ $a->walkers_count }}</td>
                        <td>{{ $a->is_active ? '✅' : '⛔' }}</td>
                        <td class="whitespace-nowrap">
                            <button class="btn btn-white btn-sm" @click="e = @js($a->only(['id', 'name', 'city', 'pincode', 'lat', 'lng', 'radius_km', 'hourly_rate', 'is_active']))">Edit</button>
                            <form method="POST" action="{{ route('admin.areas.delete', $a) }}" class="inline" onsubmit="return confirm('Delete this area?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">🗑</button></form>
                        </td>
                    </tr>
                @empty <tr><td colspan="8" class="text-center muted py-10">No areas yet. Add your first one!</td></tr> @endforelse
                </tbody>
            </table>
        </div>

        <div x-show="e" x-cloak class="fixed inset-0 z-[60] bg-black/50 grid place-items-center p-4" @keydown.escape.window="e = null">
            <template x-if="e"><form method="POST" :action="'{{ url('admin/areas') }}' + (e?.id ? '/' + e.id : '')" class="card p-6 w-full max-w-lg space-y-3 pop-in" @click.outside="e = null">
                @csrf
                <h2 class="text-2xl font-bold" x-text="e?.id ? 'Edit area' : 'New area'"></h2>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Area name</label><input name="name" class="input" x-model="e.name" required></div>
                    <div><label class="label">City</label><input name="city" class="input" x-model="e.city" required></div>
                    <div><label class="label">Pincode</label><input name="pincode" class="input" x-model="e.pincode"></div>
                    <div><label class="label">Price per hour (blank = default)</label><input name="hourly_rate" type="number" step="0.01" min="0" class="input" x-model="e.hourly_rate"></div>
                    <div><label class="label">Latitude</label><input name="lat" type="number" step="any" class="input" x-model="e.lat"></div>
                    <div><label class="label">Longitude</label><input name="lng" type="number" step="any" class="input" x-model="e.lng"></div>
                    <div><label class="label">Radius (km)</label><input name="radius_km" type="number" step="0.5" min="0.5" class="input" x-model="e.radius_km" required></div>
                    <label class="flex items-center gap-2 font-bold mt-7"><input type="checkbox" name="is_active" value="1" class="size-5 accent-coral" x-model="e.is_active"> Active</label>
                </div>
                <div class="flex gap-2 pt-2"><button class="btn flex-1">Save</button><button type="button" class="btn btn-white" @click="e = null">Cancel</button></div>
            </form></template>
        </div>
    </div>
</x-layouts.admin>
