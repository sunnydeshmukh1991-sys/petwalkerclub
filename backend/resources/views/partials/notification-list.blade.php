@if($items->isEmpty())
    <x-empty emoji="📭" title="All quiet here" text="Booking updates will show up here." />
@else
    <div class="card-flat divide-line max-w-3xl">
        @foreach($items as $n)
            @php($url = $n->data['url'] ?? null)
            <a @if($url) href="{{ $url }}" @endif class="flex gap-3 p-4 {{ $url ? 'hover:bg-[var(--soft)]' : '' }} {{ $n->read_at ? '' : 'bg-[color-mix(in_srgb,var(--color-sun)_25%,transparent)]' }}">
                <span class="text-2xl">{{ $n->read_at ? '📩' : '📬' }}</span>
                <span class="flex-1"><b class="font-display">{{ $n->title }}</b><br><span class="muted">{{ $n->body }}</span></span>
                <span class="text-xs muted whitespace-nowrap">{{ $n->created_at->diffForHumans(short: true) }}</span>
            </a>
        @endforeach
    </div>
@endif
