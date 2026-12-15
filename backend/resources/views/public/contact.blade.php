<x-layouts.public title="Contact us">
    <article class="max-w-3xl mx-auto px-5 py-10">
        <div class="card p-6 md:p-10">
            <h1 class="text-4xl font-bold mb-6">Contact us</h1>
            <div class="space-y-4 leading-relaxed">
<p>We're here to help, woof! 🐾</p>
<p>📞 Phone: {{ \App\Services\Settings::get('support_phone', '—') }}</p>
<p>✉️ Email: {{ \App\Services\Settings::get('support_email', '—') }}</p>
            </div>
        </div>
    </article>
</x-layouts.public>
