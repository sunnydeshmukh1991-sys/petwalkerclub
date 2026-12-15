{{-- Layout for pet owners and walkers: top bar + mobile bottom tabs --}}
@props(['title' => null, 'role' => 'owner'])
@php
    $tabs = $role === 'walker'
        ? [['walker.home', '🏠', 'Home'], ['walker.requests', '⚡', 'Requests'], ['walker.jobs', '📋', 'My walks'], ['walker.earnings', '💰', 'Earnings'], ['walker.kyc', '🙂', 'Profile']]
        : [['owner.home', '🏠', 'Home'], ['owner.book', '🦮', 'Book'], ['owner.bookings', '📅', 'Bookings'], ['owner.pets', '🐶', 'Pets'], ['owner.profile', '🙂', 'Profile']];
    $kycOk = $role !== 'walker' || auth()->user()?->walkerProfile?->kyc_status === 'approved';
@endphp
<x-layouts.shell :title="$title">
    <header class="sticky top-0 z-40 backdrop-blur bg-[color-mix(in_srgb,var(--bg)_85%,transparent)] border-b-3 border-[var(--line)]">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center gap-3">
            <a href="{{ route($tabs[0][0]) }}" class="mr-auto"><x-logo :size="36" class="text-lg sm:text-[22px]" /></a>
            @if($role === 'walker')<span class="pill bg-ink text-[var(--bg)] hidden sm:inline-flex">Walker</span>@endif
            <nav class="hidden md:flex items-center gap-1">
                @foreach($tabs as [$r, $i, $l])
                    @if($kycOk || $r === 'walker.kyc')
                    <a href="{{ route($r) }}" class="btn btn-sm {{ request()->routeIs($r.'*') ? 'btn-ink' : 'btn-ghost' }}">{{ $l }}</a>
                    @endif
                @endforeach
            </nav>
            @include('partials.bell')
            @include('partials.theme-toggle')
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-white btn-sm !px-3" title="Log out" aria-label="Log out">↩</button></form>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 pt-6 pb-28 md:pb-12" data-paws>
        {{ $slot }}
    </main>

    @if($kycOk)
    <nav class="md:hidden fixed bottom-3 inset-x-3 z-40 card !rounded-[22px] !shadow-[4px_4px_0_var(--line)] grid grid-cols-5 p-1.5" style="padding-bottom:max(6px,env(safe-area-inset-bottom))">
        @foreach($tabs as [$r, $i, $l])
            <a href="{{ route($r) }}" class="flex flex-col items-center gap-0.5 py-1.5 rounded-2xl text-[11px] font-display font-semibold transition {{ request()->routeIs($r.'*') ? 'bg-ink text-[var(--bg)]' : '' }}">
                <span class="text-xl leading-none {{ request()->routeIs($r.'*') ? 'pop-in' : '' }}">{{ $i }}</span>{{ $l }}
            </a>
        @endforeach
    </nav>
    @endif

    <x-slot:scripts>@include('partials.push'){{ $scripts ?? '' }}</x-slot:scripts>
</x-layouts.shell>
