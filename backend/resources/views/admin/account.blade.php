<x-layouts.admin title="Admin account">
    <div class="grid lg:grid-cols-2 gap-5 items-start">
        <form method="POST" class="card p-6 space-y-3">
            @csrf
            <h2 class="text-xl font-bold">My account</h2>
            <div><label class="label">Name</label><input name="name" class="input" value="{{ auth()->user()->name }}" required></div>
            <div><label class="label">Email</label><input name="email" type="email" class="input" value="{{ auth()->user()->email }}" required></div>
            <div><label class="label">Current password (to change password)</label><input name="current_password" type="password" class="input" autocomplete="current-password"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">New password</label><input name="password" type="password" class="input" autocomplete="new-password" minlength="8"></div>
                <div><label class="label">Confirm</label><input name="password_confirmation" type="password" class="input" autocomplete="new-password"></div>
            </div>
            <button class="btn">Save</button>
        </form>
        <div class="card p-6">
            <h2 class="text-xl font-bold mb-3">Admins</h2>
            @foreach($admins as $a)<p class="mb-1">🔐 <b>{{ $a->name }}</b> <span class="muted">{{ $a->email }}</span></p>@endforeach
            <form method="POST" action="{{ route('admin.account.add') }}" class="space-y-3 mt-5 pt-5 border-t-2 border-dashed border-[var(--line)]">
                @csrf
                <h3 class="font-bold">Add admin</h3>
                <input name="name" class="input" placeholder="Name" required>
                <input name="email" type="email" class="input" placeholder="Email" required>
                <input name="password" type="password" class="input" placeholder="Password (min 8)" required minlength="8" autocomplete="new-password">
                <button class="btn btn-white">Add admin</button>
            </form>
        </div>
    </div>
</x-layouts.admin>
