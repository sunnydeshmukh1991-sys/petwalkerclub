@props(['title' => null])
<x-layouts.shell :title="$title">
    <header class="max-w-6xl mx-auto px-5 py-4 flex items-center gap-3 flex-wrap" x-data="{ m: false }">
        <a href="{{ route('home') }}" class="mr-auto"><x-logo /></a>
        <nav class="hidden md:flex items-center gap-2">
            <a href="{{ route('home') }}#how" class="btn btn-ghost btn-sm">How it works</a>
            <a href="{{ route('public.walker') }}" class="btn btn-ghost btn-sm">Become a walker</a>
            @include('partials.theme-toggle')
            @auth
                <a href="{{ route(match(auth()->user()->role){'admin'=>'admin.dashboard','walker'=>'walker.home',default=>'owner.home'}) }}" class="btn btn-sm">My dashboard →</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm">Book a walk</a>
            @endauth
        </nav>
        <div class="md:hidden flex gap-2">@include('partials.theme-toggle')<button class="btn btn-white btn-sm !px-3" @click="m=!m" aria-label="Menu">☰</button></div>
        <div x-show="m" x-collapse x-cloak class="w-full md:hidden flex flex-col gap-2 pt-2">
            <a href="{{ route('home') }}#how" class="btn btn-white" @click="m=false">How it works</a>
            <a href="{{ route('public.walker') }}" class="btn btn-white">Become a walker</a>
            <a href="{{ route('login') }}" class="btn">Book a walk</a>
        </div>
    </header>
    {{ $slot }}
    <footer class="bg-ink text-cream mt-16">
        <div class="max-w-6xl mx-auto px-5 py-10 grid gap-8 md:grid-cols-4">
            <div class="md:col-span-2">
                <x-logo class="text-cream" />
                <p class="mt-3 opacity-80 max-w-sm">Trusted, KYC-verified walkers for your best friend. Book by the hour, now or later.</p>
            </div>
            <div class="flex flex-col gap-2">
                <b class="font-display">Join</b>
                <a href="{{ route('login') }}" class="opacity-80 hover:opacity-100">Pet parent login</a>
                <a href="{{ route('walker.login') }}" class="opacity-80 hover:opacity-100">Walker login</a>
                <a href="{{ route('public.walker') }}" class="opacity-80 hover:opacity-100">Become a walker</a>
            </div>
            <div class="flex flex-col gap-2">
                <b class="font-display">Company</b>
                <a href="{{ route('public.terms') }}" class="opacity-80 hover:opacity-100">Terms</a>
                <a href="{{ route('public.privacy') }}" class="opacity-80 hover:opacity-100">Privacy</a>
                <a href="{{ route('public.refunds') }}" class="opacity-80 hover:opacity-100">Refunds & cancellation</a>
                <a href="{{ route('public.contact') }}" class="opacity-80 hover:opacity-100">Contact us</a>
            </div>
        </div>
        <div class="text-center text-sm opacity-60 pb-6">© {{ date('Y') }} {{ \App\Services\Settings::get('site_name', 'Pet Walker Club') }}. Made with 🧡 for good boys & girls.</div>
    </footer>
</x-layouts.shell>
