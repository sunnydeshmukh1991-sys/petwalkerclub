<x-layouts.public title="Hire a trusted pet walker by the hour">
    @php($types = \App\Models\PetType::active()->get())
    @php($rate = \App\Services\Settings::money(\App\Services\Settings::num('default_hourly_rate')))
    <section class="max-w-6xl mx-auto px-5 grid md:grid-cols-[1fr_1.1fr] gap-10 items-center pt-6 pb-12">
        <div>
            <span class="pill bg-card bg-[var(--card)] sticker mb-4">🐾 KYC-verified walkers near you</span>
            <h1 class="text-[clamp(42px,6.5vw,72px)] leading-[1.02] font-bold">
                @foreach(['Walks', 'that', 'make', 'tails', 'go'] as $i => $w)<span class="inline-block pop-in" style="animation-delay:{{ $i * .08 }}s">{{ $w }}</span> @endforeach
                <span class="inline-block pop-in text-coral" style="animation-delay:.45s">brrr.</span>
            </h1>
            <p class="text-lg md:text-xl mt-5 max-w-xl">Book a friendly walker for an hour or more. Right now ⚡ or any time you like 📅. Track the walk live and pay securely.</p>
            <div class="flex flex-wrap gap-3 mt-7">
                <a href="{{ route('login') }}" class="btn text-lg !px-7">Book a walk 🦮</a>
                <a href="{{ route('public.walker') }}" class="btn btn-white text-lg">Become a walker</a>
            </div>
            <div class="flex flex-wrap gap-2 mt-7">
                @foreach($types as $t)<span class="chip !cursor-default">{{ $t->emoji }} {{ $t->name }}</span>@endforeach
            </div>
            <p class="mt-5 font-display font-semibold">From <span class="text-coral text-2xl">{{ $rate }}</span>/hour · no subscription</p>
        </div>
        <div>@include('partials.park-scene')<p class="text-sm muted text-center mt-4">Psst… tap the dogs 👆</p></div>
    </section>

    <div class="bg-ink text-sun overflow-hidden border-y-4 border-[var(--line)] py-3 -rotate-1 scale-[1.02]">
        <div class="marquee flex gap-10 whitespace-nowrap font-display text-2xl font-bold w-max">
            @for($i = 0; $i < 2; $i++)
                @foreach(['⚡ Instant walks', '📅 Schedule ahead', '📍 Live tracking', '⭐ Rated walkers', '🔐 OTP-secured start', '💳 UPI & cards'] as $m)<span>{{ $m }}</span><span>✦</span>@endforeach
            @endfor
        </div>
    </div>

    <section id="how" class="max-w-6xl mx-auto px-5 py-16">
        <h2 class="text-4xl md:text-5xl font-bold text-center">How it works</h2>
        <p class="text-center muted mt-2 text-lg">Three taps. One happy pup.</p>
        <div class="grid md:grid-cols-3 gap-6 mt-10">
            @foreach([
                ['🐶', 'Add your pet', 'Dog, cat or other buddy. Size, breed, quirks. We pass it on to your walker.', 'bg-sky'],
                ['🗓️', 'Pick a time & walker', 'Go instant or schedule. Filter by area and pet type, then choose a walker or let us match.', 'bg-pink'],
                ['🦮', 'Walk & rate', 'Share your 4-digit OTP to start. Follow live, then rate each other after the walk.', 'bg-mint'],
            ] as $i => [$e, $h, $p, $c])
                <div class="card card-hover p-6 pop-in" style="animation-delay:{{ $i * .1 }}s">
                    <div class="size-16 rounded-2xl {{ $c }} border-3 border-[var(--line)] grid place-items-center text-3xl wiggle">{{ $e }}</div>
                    <div class="font-display text-coral font-bold mt-4">Step {{ $i + 1 }}</div>
                    <h3 class="text-2xl font-bold">{{ $h }}</h3>
                    <p class="mt-2 muted">{{ $p }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-5">
        <div class="card bg-coral! text-white p-8 md:p-12 grid md:grid-cols-[1.4fr_1fr] gap-8 items-center overflow-hidden relative">
            <div>
                <h2 class="text-4xl md:text-5xl font-bold">Love dogs? Get paid to walk them.</h2>
                <p class="mt-3 text-lg opacity-95">Pick your areas and hours, go online, and accept walks near you. Weekly payouts to your UPI.</p>
                <a href="{{ route('walker.login') }}" class="btn btn-sun mt-6 text-lg">Join as a walker →</a>
            </div>
            <div class="text-[120px] text-center floaty select-none">🦮</div>
        </div>
    </section>

    <section class="max-w-4xl mx-auto px-5 py-16" x-data="{ o: 0 }">
        <h2 class="text-4xl font-bold text-center mb-8">FAQ</h2>
        @foreach([
            ['How fast is an instant walk?', 'An online walker near you accepts the request, usually within minutes, and arrives in about '.\App\Services\Settings::get('instant_lead_minutes', 30).' minutes.'],
            ['Are walkers verified?', 'Yes. Every walker submits a government ID and a selfie. Our team reviews them before the walker can take bookings.'],
            ['How does the walk start?', 'You get a 4-digit OTP. The walker enters it when they pick up your pet, so the walk only starts when you hand over.'],
            ['Can I cancel?', 'Yes. You get a full refund until '.\App\Services\Settings::get('free_cancel_hours', 2).' hours before the start. See our refund policy for details.'],
        ] as $i => [$q, $a])
            <div class="card-flat mb-3 overflow-hidden">
                <button class="w-full text-left p-5 font-display font-bold text-lg flex justify-between gap-4" @click="o = o === {{ $i + 1 }} ? 0 : {{ $i + 1 }}">
                    {{ $q }}<span class="transition" :class="o === {{ $i + 1 }} && 'rotate-45'">＋</span>
                </button>
                <div x-show="o === {{ $i + 1 }}" x-collapse x-cloak><p class="px-5 pb-5 muted">{{ $a }}</p></div>
            </div>
        @endforeach
    </section>
</x-layouts.public>
