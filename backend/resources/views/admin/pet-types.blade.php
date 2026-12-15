<x-layouts.admin title="Pet types">
    <div x-data="{ e: null }">
        <div class="flex justify-between items-center mb-4 gap-3 flex-wrap"><p class="muted">Pets owners can book for. Add an extra charge per hour for pets that need more care.</p><button class="btn" @click="e = { id: null, name: '', emoji: '🐾', extra_per_hour: 0, sort: 0, is_active: true }">＋ Add type</button></div>
        <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @forelse($items as $t)
                <div class="card p-5 {{ $t->is_active ? '' : 'opacity-60' }}">
                    <div class="text-5xl">{{ $t->emoji }}</div>
                    <h3 class="text-xl font-bold mt-2">{{ $t->name }}</h3>
                    <p class="muted text-sm">Extra: {{ money($t->extra_per_hour) }}/h · {{ $t->is_active ? 'Active' : 'Hidden' }}</p>
                    <div class="flex gap-2 mt-3">
                        <button class="btn btn-white btn-sm" @click="e = @js($t->only(['id', 'name', 'emoji', 'extra_per_hour', 'sort', 'is_active']))">Edit</button>
                        <form method="POST" action="{{ route('admin.pet-types.delete', $t) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">🗑</button></form>
                    </div>
                </div>
            @empty <p class="muted">No pet types yet.</p> @endforelse
        </div>
        <div x-show="e" x-cloak class="fixed inset-0 z-[60] bg-black/50 grid place-items-center p-4" @keydown.escape.window="e = null">
            <template x-if="e"><form method="POST" :action="'{{ url('admin/pet-types') }}' + (e?.id ? '/' + e.id : '')" class="card p-6 w-full max-w-md space-y-3 pop-in" @click.outside="e = null">
                @csrf
                <h2 class="text-2xl font-bold" x-text="e?.id ? 'Edit pet type' : 'New pet type'"></h2>
                <div class="grid grid-cols-[90px_1fr] gap-3">
                    <div><label class="label">Emoji</label><input name="emoji" class="input text-center text-2xl" x-model="e.emoji" required maxlength="16"></div>
                    <div><label class="label">Name</label><input name="name" class="input" x-model="e.name" required></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Extra per hour</label><input name="extra_per_hour" type="number" step="0.01" min="0" class="input" x-model="e.extra_per_hour" required></div>
                    <div><label class="label">Sort order</label><input name="sort" type="number" min="0" class="input" x-model="e.sort"></div>
                </div>
                <label class="flex items-center gap-2 font-bold"><input type="checkbox" name="is_active" value="1" class="size-5 accent-coral" x-model="e.is_active"> Active</label>
                <div class="flex gap-2"><button class="btn flex-1">Save</button><button type="button" class="btn btn-white" @click="e = null">Cancel</button></div>
            </form></template>
        </div>
    </div>
</x-layouts.admin>
