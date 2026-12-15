<x-layouts.shell title="Admin login" bodyClass="bg-ink!">
    <div class="min-h-dvh grid place-items-center p-5" data-paws>
        <form method="POST" action="{{ route('admin.login') }}" class="card p-8 w-full max-w-sm space-y-4 pop-in">
            @csrf
            <x-logo />
            <h1 class="text-3xl font-bold pt-2">Admin panel 🔐</h1>
            <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="username"></div>
            <div><label class="label" for="password">Password</label><input id="password" name="password" type="password" class="input" required autocomplete="current-password"></div>
            <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="remember" class="size-4 accent-coral"> Keep me signed in</label>
            @error('email')<p class="err">{{ $message }}</p>@enderror
            <button class="btn w-full">Sign in</button>
        </form>
    </div>
</x-layouts.shell>
