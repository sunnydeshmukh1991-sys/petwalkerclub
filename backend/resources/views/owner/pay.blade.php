<x-layouts.shell title="Payment">
    <div class="min-h-dvh grid place-items-center p-5" data-paws>
        <div class="card p-8 text-center max-w-sm w-full pop-in">
            <div class="text-6xl floaty inline-block">💳</div>
            <h1 class="text-2xl font-bold mt-3">Opening secure payment…</h1>
            <p class="muted mt-1">{{ $b->pet->name }} · {{ $b->hours }}h · <b>{{ money($b->total) }}</b></p>
            <button id="payBtn" class="btn w-full mt-6">Pay {{ money($b->total) }}</button>
            <a href="{{ route('owner.bookings.show', $b) }}" class="block mt-3 underline muted text-sm">Pay later</a>
        </div>
    </div>
    <x-slot:scripts>
    <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    <script>
        const go = () => {
            try { Cashfree({ mode: @js($mode) }).checkout({ paymentSessionId: @js($sessionId), redirectTarget: '_self' }); }
            catch (e) { toast('Could not open payment. Tap Pay to retry.', 'err'); }
        };
        document.getElementById('payBtn').addEventListener('click', go);
        window.addEventListener('load', () => setTimeout(go, 400));
    </script>
    </x-slot:scripts>
</x-layouts.shell>
