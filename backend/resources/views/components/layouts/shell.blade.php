@props(['title' => null, 'bodyClass' => ''])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffd34d">
    <title>{{ $title ? $title.' · ' : '' }}{{ \App\Services\Settings::get('site_name', 'Pet Walker Club') }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='20' cy='20' r='19' fill='%23ff5a36'/%3E%3Cg fill='%23fff'%3E%3Cellipse cx='20' cy='25' rx='7' ry='6'/%3E%3Ccircle cx='11' cy='17' r='3'/%3E%3Ccircle cx='16' cy='11' r='3'/%3E%3Ccircle cx='24' cy='11' r='3'/%3E%3Ccircle cx='29' cy='17' r='3'/%3E%3C/g%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script>try{var t=localStorage.getItem('pwc-theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
    @if(is_file(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        {{-- Missing build folder (bad upload): don't crash the whole site. --}}
        <style>body{font-family:Nunito,sans-serif;background:#ffd34d;color:#1d1a2f}</style>
        <div style="background:#ff5a36;color:#fff;padding:10px 16px;font-weight:700;text-align:center">Site styles are missing: upload the <code>public/build</code> folder from the latest zip.</div>
    @endif
    {{ $head ?? '' }}
</head>
<body class="min-h-dvh antialiased {{ $bodyClass }}">
    {{ $slot }}

    {{-- Toasts --}}
    <div x-data="{ items: [] }"
         x-init="@foreach (['success' => 'ok', 'error' => 'err', 'info' => 'info'] as $k => $t) @if(session($k)) $nextTick(() => toast(@js(session($k)), '{{ $t }}')); @endif @endforeach
                 @if($errors->any()) $nextTick(() => toast(@js($errors->first()), 'err')); @endif"
         @toast.window="const id = Date.now() + Math.random(); items.push({ id, ...$event.detail }); setTimeout(() => items = items.filter(i => i.id !== id), 4500)"
         class="fixed z-[100] bottom-4 left-1/2 -translate-x-1/2 flex flex-col gap-2 w-[min(92vw,420px)] pointer-events-none" aria-live="polite">
        <template x-for="t in items" :key="t.id">
            <div class="card-flat pop-in px-4 py-3 font-bold flex items-start gap-3 pointer-events-auto shadow-[4px_4px_0_var(--line)]"
                 :class="{ 'bg-mint! text-white': t.type === 'ok', 'bg-pink! text-ink': t.type === 'err' }">
                <span x-text="t.type === 'ok' ? '✅' : (t.type === 'err' ? '⚠️' : '💬')"></span>
                <span x-text="t.msg" class="flex-1"></span>
                <button class="opacity-60 hover:opacity-100" @click="items = items.filter(i => i.id !== t.id)" aria-label="Close">✕</button>
            </div>
        </template>
    </div>
    {{ $scripts ?? '' }}
</body>
</html>
