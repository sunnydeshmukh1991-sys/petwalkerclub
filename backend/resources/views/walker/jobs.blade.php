<x-layouts.app title="My walks" role="walker">
    <div class="flex items-center justify-between gap-3 flex-wrap mb-5">
        <h1 class="text-3xl font-bold">My walks 📋</h1>
        <div class="flex p-1 rounded-full border-3 border-[var(--line)] bg-[var(--card)]">
            <a href="?tab=upcoming" class="px-4 py-1.5 rounded-full font-display font-semibold {{ $tab !== 'past' ? 'bg-ink text-[var(--bg)]' : '' }}">Upcoming</a>
            <a href="?tab=past" class="px-4 py-1.5 rounded-full font-display font-semibold {{ $tab === 'past' ? 'bg-ink text-[var(--bg)]' : '' }}">Past</a>
        </div>
    </div>
    @forelse($jobs as $b) @include('walker._job-card', ['b' => $b]) @empty <x-empty emoji="🦴" title="Nothing here yet" /> @endforelse
    <div class="mt-4">{{ $jobs->links() }}</div>
</x-layouts.app>
