<x-layouts.app :title="$pet->exists ? 'Edit pet' : 'Add pet'">
    <div class="max-w-xl mx-auto">
        <h1 class="text-3xl font-bold mb-5">{{ $pet->exists ? 'Edit '.$pet->name : 'Add your pet 🐾' }}</h1>
        <form method="POST" action="{{ $pet->exists ? route('owner.pets.update', $pet) : route('owner.pets.store') }}" enctype="multipart/form-data" class="card p-6 space-y-5"
              x-data="{ prev: @js($pet->photoUrl()), type: '{{ old('pet_type_id', $pet->pet_type_id) }}', size: '{{ old('size', $pet->size ?? 'medium') }}' }">
            @csrf
            <div class="flex justify-center">
                <label class="avatar size-28 bg-sun! text-4xl cursor-pointer hover:rotate-3 transition" title="Add photo">
                    <template x-if="prev"><img :src="prev" alt=""></template><span x-show="!prev">📷</span>
                    <input type="file" name="photo" accept="image/*" class="hidden" @change="prev = URL.createObjectURL($event.target.files[0])">
                </label>
            </div>
            <div><label class="label" for="name">Name</label><input id="name" name="name" class="input" value="{{ old('name', $pet->name) }}" required maxlength="50" placeholder="Bruno"></div>
            <div>
                <span class="label">Pet type</span>
                <div class="flex flex-wrap gap-2">
                    @foreach($types as $t)
                        <label><input type="radio" name="pet_type_id" value="{{ $t->id }}" class="sr-only" x-model="type" required><span class="chip">{{ $t->emoji }} {{ $t->name }}</span></label>
                    @endforeach
                </div>
            </div>
            <div>
                <span class="label">Size</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach(['small' => '🐁 Small', 'medium' => '🐕 Medium', 'large' => '🐻 Large'] as $k => $l)
                        <label><input type="radio" name="size" value="{{ $k }}" class="sr-only" x-model="size"><span class="chip w-full justify-center">{{ $l }}</span></label>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="breed">Breed</label><input id="breed" name="breed" class="input" value="{{ old('breed', $pet->breed) }}" maxlength="60" placeholder="Indie, Labrador…"></div>
                <div><label class="label" for="age">Age (years)</label><input id="age" name="age" type="number" min="0" max="40" class="input" value="{{ old('age', $pet->age) }}"></div>
            </div>
            <div x-data="{ vac: '' }">
                <label class="label" for="vaccine_certificate">Vaccination certificate <span class="text-coral">*</span></label>
                <label for="vaccine_certificate" class="card-flat border-dashed! p-4 flex items-center gap-3 cursor-pointer hover:-translate-y-0.5 transition">
                    <span class="text-3xl">💉</span>
                    <span class="flex-1 min-w-0">
                        <b class="font-display block truncate" x-text="vac || '{{ $pet->vaccine_certificate ? 'Certificate uploaded ✅ (tap to replace)' : 'Upload photo or PDF' }}'"></b>
                        <span class="text-xs muted">Required for every pet · JPG, PNG, WEBP or PDF · max 6 MB</span>
                    </span>
                    @if($pet->vaccine_certificate)<a href="{{ route('owner.pets.vaccine', $pet) }}" target="_blank" class="btn btn-white btn-sm" @click.stop>View</a>@endif
                </label>
                <input id="vaccine_certificate" type="file" name="vaccine_certificate" accept="image/*,application/pdf" class="sr-only" @change="vac = $event.target.files[0]?.name || ''" {{ $pet->vaccine_certificate ? '' : 'required' }}>
                @error('vaccine_certificate')<p class="text-sm font-bold text-coral mt-1">{{ $message }}</p>@enderror
            </div>
            <div><label class="label" for="notes">Notes for walker</label><textarea id="notes" name="notes" class="input" maxlength="1000" placeholder="Pulls on leash, scared of bikes, loves treats…">{{ old('notes', $pet->notes) }}</textarea></div>
            <button class="btn w-full">Save pet</button>
        </form>
        @if($pet->exists)
            <form method="POST" action="{{ route('owner.pets.delete', $pet) }}" class="text-center mt-4" onsubmit="return confirm('Remove {{ e($pet->name) }}?')">@csrf @method('DELETE')<button class="underline muted text-sm">Remove pet</button></form>
        @endif
    </div>
</x-layouts.app>
