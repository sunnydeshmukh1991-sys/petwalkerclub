<x-layouts.app title="Profile">
    <div class="max-w-xl mx-auto">
        <h1 class="text-3xl font-bold mb-5">Your profile 🙂</h1>
        <form method="POST" enctype="multipart/form-data" class="card p-6 space-y-4" x-data="{ prev: @js($user->avatarUrl()) }">
            @csrf
            <div class="flex items-center gap-4">
                <label class="avatar size-20 cursor-pointer text-2xl" title="Change photo">
                    <template x-if="prev"><img :src="prev" alt=""></template><span x-show="!prev">{{ $user->initials() }}</span>
                    <input type="file" name="avatar" accept="image/*" class="hidden" @change="prev = URL.createObjectURL($event.target.files[0])">
                </label>
                <div><b class="font-display text-lg">+91 {{ $user->phone }}</b><p class="muted text-sm">Tap the circle to add a photo</p></div>
            </div>
            <div><label class="label" for="name">Name</label><input id="name" name="name" class="input" value="{{ old('name', $user->name) }}" required maxlength="80"></div>
            <div><label class="label" for="email">Email (for receipts)</label><input id="email" name="email" type="email" class="input" value="{{ old('email', $user->email) }}" maxlength="120"></div>
            <button class="btn w-full">Save</button>
        </form>
    </div>
</x-layouts.app>
