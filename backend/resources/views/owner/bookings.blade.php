<x-layouts.app title="Bookings">
    <div class="flex items-center justify-between gap-3 flex-wrap mb-5">
        <h1 class="text-3xl font-bold">Bookings 📅</h1>
        <div class="flex p-1 rounded-full border-3 border-[var(--line)] bg-[var(--card)]">
            <a href="?tab=upcoming" class="px-4 py-1.5 rounded-full font-display font-semibold {{ $tab !== 'past' ? 'bg-ink text-[var(--bg)]' : '' }}">Upcoming</a>
            <a href="?tab=past" class="px-4 py-1.5 rounded-full font-display font-semibold {{ $tab === 'past' ? 'bg-ink text-[var(--bg)]' : '' }}">Past</a>
        </div>
    </div>
    @forelse($bookings as $b)
        @include('owner._booking-card', ['b' => $b])
    @empty
        <x-empty emoji="🗓️" title="{{ $tab === 'past' ? 'No past walks yet' : 'Nothing upcoming' }}"><a href="{{ route('owner.book') }}" class="btn">Book a walk</a></x-empty>
    @endforelse
    <div class="mt-4">{{ $bookings->links() }}</div>
</x-layouts.app>
