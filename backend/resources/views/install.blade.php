<x-layouts.shell title="Install">
    <div class="min-h-dvh grid place-items-center p-5" data-paws>
        <div class="card p-8 w-full max-w-md pop-in">
            <x-logo />
            <h1 class="text-3xl font-bold mt-4">Let's set up 🚀</h1>
            @if(!$dbOk)
                <div class="card-flat bg-pink! text-ink p-4 mt-4"><b>Database not connected.</b><p class="text-sm mt-1">Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in your <code>.env</code> file, then reload.</p><p class="text-xs mt-2 break-all opacity-70">{{ \Illuminate\Support\Str::limit($dbError, 200) }}</p></div>
            @else
                <p class="muted mt-1">Database connected ✔. Create the first admin account.</p>
                <form method="POST" class="space-y-3 mt-5">@csrf
                    <input name="name" class="input" placeholder="Your name" required value="{{ old('name') }}">
                    <input name="email" type="email" class="input" placeholder="Admin email" required value="{{ old('email') }}">
                    <input name="password" type="password" class="input" placeholder="Password (min 8)" required minlength="8" autocomplete="new-password">
                    <input name="password_confirmation" type="password" class="input" placeholder="Confirm password" required autocomplete="new-password">
                    <button class="btn w-full">Install</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.shell>
