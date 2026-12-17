<x-layouts.app title="My pets">
    <div class="flex items-center justify-between mb-5"><h1 class="text-3xl font-bold">My pets 🐶</h1><a href="{{ route('owner.pets.create') }}" class="btn">＋ Add pet</a></div>
    @if($pets->isEmpty())
        <x-empty emoji="🐕" title="No pets yet" text="Add your first buddy so walkers know who they're meeting."><a href="{{ route('owner.pets.create') }}" class="btn">Add pet</a></x-empty>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($pets as $i => $p)
                <div class="card card-hover p-5 pop-in" style="animation-delay:{{ $i * .05 }}s">
                    <div class="flex items-center gap-4">
                        <span class="avatar size-20 bg-sun! text-4xl">@if($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="">@else{{ $p->petType->emoji }}@endif</span>
                        <div>
                            <h2 class="text-2xl font-bold">{{ $p->name }}</h2>
                            <p class="muted">{{ $p->petType->name }}{{ $p->breed ? ' · '.$p->breed : '' }}</p>
                            @if($p->hasVaccine())<span class="chip text-xs! py-0.5! mt-1">💉 Vaccinated</span>@else<a href="{{ route('owner.pets.edit', $p) }}" class="chip text-xs! py-0.5! mt-1 bg-coral! text-white!">⚠️ Upload vaccine certificate</a>@endif
                            <div class="flex gap-1 mt-1"><span class="pill">{{ ucfirst($p->size) }}</span>@if($p->ageLabel())<span class="pill">🎂 {{ $p->ageLabel() }}</span>@endif</div>
                        </div>
                    </div>
                    @if($p->notes)<p class="mt-3 text-sm muted line-clamp-2">{{ $p->notes }}</p>@endif
                    <div class="flex gap-2 mt-4">
                        <a href="{{ route('owner.book', ['pet' => $p->id]) }}" class="btn btn-sm flex-1">Book walk</a>
                        <a href="{{ route('owner.pets.edit', $p) }}" class="btn btn-white btn-sm">Edit</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.app>
