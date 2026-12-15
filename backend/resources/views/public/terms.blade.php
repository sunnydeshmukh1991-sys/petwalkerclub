<x-layouts.public title="Terms of service">
    <article class="max-w-3xl mx-auto px-5 py-10">
        <div class="card p-6 md:p-10">
            <h1 class="text-4xl font-bold mb-6">Terms of service</h1>
            <div class="space-y-4 leading-relaxed">
<p>By using {{ \App\Services\Settings::get('site_name', 'Pet Walker Club') }} you agree to these terms. Pet parents book independent, KYC-verified walkers through our platform. Walkers are responsible for the safe care of pets during the booked hours and must follow the owner's instructions.</p>
<p>Bookings are charged per hour at the price shown at checkout, which may include a surge multiplier during busy times. The walk starts only when the walker enters the owner's 4-digit OTP.</p>
<p>Owners must share accurate information about their pet, including temperament and health needs. We may suspend accounts that misuse the platform, give false information or behave unsafely.</p>
<p>Questions? Visit our <a class="underline" href="{{ route('public.contact') }}">contact page</a>.</p>
            </div>
        </div>
    </article>
</x-layouts.public>
