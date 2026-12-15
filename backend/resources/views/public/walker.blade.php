<x-layouts.public title="Become a pet walker">
    <section class="max-w-5xl mx-auto px-5 py-10 text-center">
        <span class="pill bg-[var(--card)] sticker">💸 Earn on your schedule</span>
        <h1 class="text-[clamp(40px,6vw,68px)] font-bold leading-tight mt-4">Walk dogs.<br><span class="text-coral">Get paid.</span> Repeat.</h1>
        <p class="text-xl mt-4 max-w-2xl mx-auto">Join {{ \App\Services\Settings::get('site_name', 'Pet Walker Club') }} as a walker. Choose your areas, go online when you're free, and accept walks near you.</p>
        <a href="{{ route('walker.login') }}" class="btn text-lg mt-8 !px-8">Sign up with your phone →</a>
        <div class="grid sm:grid-cols-3 gap-5 mt-14 text-left">
            @foreach([['📱', 'Sign up with OTP', 'Just your mobile number. No passwords.'], ['🪪', 'Finish KYC', 'Upload an ID and selfie. We usually review within 24 hours.'], ['🟢', 'Go online & earn', 'Accept instant or scheduled walks and keep '.(100 - (int) \App\Services\Settings::num('platform_commission_pct')).'% of each fare.']] as [$e, $h, $p])
                <div class="card card-hover p-6"><div class="text-4xl">{{ $e }}</div><h3 class="text-xl font-bold mt-3">{{ $h }}</h3><p class="muted mt-1">{{ $p }}</p></div>
            @endforeach
        </div>
    </section>
</x-layouts.public>
