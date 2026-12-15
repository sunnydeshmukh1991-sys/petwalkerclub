<x-layouts.public title="Refund & cancellation policy">
    <article class="max-w-3xl mx-auto px-5 py-10">
        <div class="card p-6 md:p-10">
            <h1 class="text-4xl font-bold mb-6">Refund & cancellation policy</h1>
            <div class="space-y-4 leading-relaxed">
<p><b>Full refund</b> if you cancel more than {{ \App\Services\Settings::get('free_cancel_hours', 2) }} hours before the start, or any time before a walker accepts.</p>
<p><b>Late cancellation:</b> after a walker is assigned and within {{ \App\Services\Settings::get('free_cancel_hours', 2) }} hours of the start, a {{ \App\Services\Settings::get('late_cancel_fee_pct', 20) }}% fee applies and the rest is refunded.</p>
<p><b>No walker found:</b> if no walker accepts in time, your booking is cancelled automatically with a full refund.</p>
<p>Refunds go back to the original payment method within 5–7 working days.</p>
            </div>
        </div>
    </article>
</x-layouts.public>
