@props(['title' => null])
@php
    $kycPending = \App\Models\WalkerProfile::where('kyc_status', 'pending')->count();
    $nav = [
        ['admin.dashboard', '📊', 'Dashboard'],
        ['admin.bookings', '📅', 'Bookings'],
        ['admin.walkers', '🦮', 'Walkers', $kycPending],
        ['admin.walkers.live', '🟢', 'Live walkers'],
        ['admin.owners', '🐶', 'Pet owners'],
        ['admin.areas', '📍', 'Areas'],
        ['admin.pet-types', '🐾', 'Pet types'],
        ['admin.surge', '⚡', 'Price surge'],
        ['admin.reports', '📈', 'Reports'],
        ['admin.settings', '⚙️', 'Settings & keys'],
        ['admin.system', '🛠️', 'System update', count(\App\Http\Controllers\Admin\SettingsController::pendingMigrations()) ?: null],
        ['admin.account', '🔐', 'Admin account'],
    ];
@endphp
<x-layouts.shell :title="$title" bodyClass="bg-[var(--soft)]!">
    <div x-data="{ open: false }" class="min-h-dvh md:grid md:grid-cols-[250px_1fr]">
        <aside class="fixed md:sticky top-0 z-50 h-dvh w-[250px] bg-ink text-cream flex flex-col p-4 transition-transform md:translate-x-0"
               :class="open ? 'translate-x-0' : '-translate-x-full'">
            <a href="{{ route('admin.dashboard') }}" class="mb-1 px-2 text-cream"><x-logo :size="34" class="!text-lg" /></a>
            <span class="pill bg-coral text-white border-cream self-start ml-2 mb-4">Admin</span>
            <nav class="flex-1 overflow-y-auto flex flex-col gap-1">
                @foreach($nav as $n)
                    <a href="{{ route($n[0]) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl font-display font-semibold transition {{ (request()->routeIs($n[0].'*') && ! ($n[0] === 'admin.walkers' && request()->routeIs('admin.walkers.live'))) ? 'bg-sun text-ink' : 'hover:bg-white/10' }}">
                        <span>{{ $n[1] }}</span><span class="flex-1">{{ $n[2] }}</span>
                        @if(!empty($n[3]))<span class="bg-coral text-white text-xs rounded-full px-2 py-0.5">{{ $n[3] }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="pt-3 border-t border-white/20">@csrf
                <button class="w-full text-left px-3 py-2 rounded-2xl hover:bg-white/10 font-display">↩ Log out</button>
            </form>
        </aside>
        <div x-show="open" x-cloak @click="open=false" class="fixed inset-0 bg-black/40 z-40 md:hidden"></div>

        <div class="min-w-0">
            <header class="sticky top-0 z-30 bg-[color-mix(in_srgb,var(--soft)_88%,transparent)] backdrop-blur border-b-2 border-[color-mix(in_srgb,var(--line)_15%,transparent)]">
                <div class="px-4 md:px-8 h-16 flex items-center gap-3">
                    <button class="btn btn-white btn-sm !px-3 md:hidden" @click="open=true" aria-label="Menu">☰</button>
                    <h1 class="text-xl md:text-2xl font-bold mr-auto truncate">{{ $title }}</h1>
                    {{ $actions ?? '' }}
                    @include('partials.bell')
                    @include('partials.theme-toggle')
                </div>
            </header>
            <main class="p-4 md:p-8">{{ $slot }}</main>
        </div>
    </div>
    <x-slot:scripts>@include('partials.push'){{ $scripts ?? '' }}</x-slot:scripts>
</x-layouts.shell>
