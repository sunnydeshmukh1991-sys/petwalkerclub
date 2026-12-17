@php($u = auth()->user())
<x-layouts.app title="Home">
    <section class="grid md:grid-cols-[1.4fr_1fr] gap-5">
        <div class="card bg-coral! text-white p-6 md:p-8 relative overflow-hidden pop-in">
            <p class="font-display opacity-90">Hey {{ explode(' ', $u->displayName())[0] }} 👋</p>
            <h1 class="text-4xl md:text-5xl font-bold leading-tight mt-1">Walkies time?</h1>
            <p class="mt-2 opacity-95 max-w-md">Book a verified walker now or schedule for later.</p>
            <div class="flex flex-wrap gap-3 mt-6 relative z-10">
                <a href="{{ route('owner.book', ['type' => 'instant']) }}" class="btn btn-sun">⚡ Walk now</a>
                <a href="{{ route('owner.book', ['type' => 'scheduled']) }}" class="btn btn-white">📅 Schedule</a>
            </div>
            <div class="absolute -right-4 -bottom-6 text-[80px] sm:text-[130px] opacity-90 floaty select-none pointer-events-none">🐕</div>
        </div>
        <div class="card p-6 pop-in" style="animation-delay:.08s">
            <div class="flex items-center justify-between"><h2 class="text-2xl font-bold">My pets</h2><a href="{{ route('owner.pets.create') }}" class="btn btn-sm">＋ Add</a></div>
            <div class="flex gap-3 mt-4 overflow-x-auto pb-1">
                @forelse($pets as $p)
                    <a href="{{ route('owner.pets.edit', $p) }}" class="shrink-0 text-center w-20 group">
                        <span class="avatar size-16 mx-auto bg-sun! text-3xl group-hover:-rotate-6 transition">@if($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="">@else{{ $p->petType->emoji }}@endif</span>
                        <span class="block font-display font-semibold mt-1 truncate">{{ $p->name }}</span>@if($p->ageLabel())<span class="block text-xs muted leading-tight">{{ $p->ageLabel() }}</span>@endif
                    </a>
                @empty
                    <p class="muted">No pets yet. Add your buddy to start booking 🐾</p>
                @endforelse
            </div>
        </div>
    </section>

    @if($toRate)
        <a href="{{ route('owner.bookings', ['tab' => 'past']) }}" class="card-flat bg-sun! text-ink flex items-center gap-3 p-4 mt-5 card-hover">
            <span class="text-2xl">⭐</span><b class="flex-1">You have {{ $toRate }} walk{{ $toRate > 1 ? 's' : '' }} to rate. Help other pet parents!</b><span>→</span>
        </a>
    @endif

    <section class="mt-8">
        <h2 class="text-2xl font-bold mb-3">Active & upcoming</h2>
        @forelse($active as $b)
            @include('owner._booking-card', ['b' => $b])
        @empty
            <x-empty emoji="🦴" title="No walks planned" text="Your pup is waiting by the door…"><a href="{{ route('owner.book') }}" class="btn">Book a walk</a></x-empty>
        @endforelse
    </section>

    @if($recent->isNotEmpty())
        <section class="mt-8">
            <div class="flex justify-between items-center mb-3"><h2 class="text-2xl font-bold">Recent</h2><a class="underline font-bold" href="{{ route('owner.bookings', ['tab' => 'past']) }}">See all</a></div>
            @foreach($recent as $b) @include('owner._booking-card', ['b' => $b]) @endforeach
        </section>
    @endif
</x-layouts.app>
