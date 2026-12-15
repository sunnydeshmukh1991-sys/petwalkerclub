@php($isWalker = $role === 'walker')
<x-layouts.shell :title="$isWalker ? 'Walker login' : 'Login'">
    <div class="min-h-dvh grid lg:grid-cols-2">
        <div class="hidden lg:flex flex-col justify-between p-10 {{ $isWalker ? 'bg-coral text-white' : 'bg-ink text-sun' }} relative overflow-hidden" data-paws>
            <a href="{{ route('home') }}"><x-logo /></a>
            <div>
                <div class="text-[140px] leading-none floaty select-none">{{ $isWalker ? '🦮' : '🐕' }}</div>
                <h2 class="text-5xl font-bold mt-6 leading-tight">{!! $isWalker ? 'Your next walk<br>is one tap away.' : 'Happy walks,<br>happy pups.' !!}</h2>
                <p class="text-lg mt-3 opacity-90">{{ $isWalker ? 'Sign in, finish KYC, go online and start earning.' : 'Book a verified walker in under a minute.' }}</p>
            </div>
            <p class="opacity-70 text-sm">Tap anywhere for paw prints 🐾</p>
        </div>

        <div class="flex items-center justify-center p-5">
            <div class="w-full max-w-md" x-data="otpLogin('{{ $role }}')">
                <a href="{{ route('home') }}" class="lg:hidden inline-block mb-8"><x-logo /></a>
                <div class="card p-6 sm:p-8 pop-in">
                    <div class="flex gap-2 mb-6 p-1 rounded-full border-3 border-[var(--line)] bg-[var(--soft)]">
                        <a href="{{ route('login') }}" class="flex-1 text-center py-2 rounded-full font-display font-semibold {{ !$isWalker ? 'bg-ink text-[var(--bg)]' : '' }}">🐶 Pet parent</a>
                        <a href="{{ route('walker.login') }}" class="flex-1 text-center py-2 rounded-full font-display font-semibold {{ $isWalker ? 'bg-ink text-[var(--bg)]' : '' }}">🦮 Walker</a>
                    </div>

                    <template x-if="step === 1">
                        <form @submit.prevent="send" class="space-y-4">
                            <div>
                                <h1 class="text-3xl font-bold">Hey there 👋</h1>
                                <p class="muted mt-1">Enter your mobile number. We'll text you a 6-digit code.</p>
                            </div>
                            <div>
                                <label class="label" for="phone">Mobile number</label>
                                <div class="flex items-stretch gap-2">
                                    <span class="input !w-auto grid place-items-center font-bold">+91</span>
                                    <input id="phone" x-model="phone" class="input text-lg tracking-wider" inputmode="numeric" autocomplete="tel-national" maxlength="10" placeholder="98765 43210" required x-ref="phone" x-init="$el.focus()">
                                </div>
                            </div>
                            <button class="btn w-full text-lg" :disabled="busy"><span x-show="!busy">Send OTP →</span><span x-show="busy" x-cloak>Sending…</span></button>
                        </form>
                    </template>

                    <template x-if="step === 2">
                        <form @submit.prevent="verify" class="space-y-4">
                            <div>
                                <button type="button" class="text-sm muted underline" @click="step = 1; otp = ''">← Change number</button>
                                <h1 class="text-3xl font-bold mt-2">Enter code 🔐</h1>
                                <p class="muted mt-1">Sent to +91 <b x-text="phone"></b></p>
                                @if($testMode)<p class="pill pill-pending mt-2">Test mode: use 123456</p>@endif
                            </div>
                            <div class="flex gap-2 justify-between" @paste.prevent="paste($event)">
                                <template x-for="(d, i) in 6" :key="i">
                                    <input class="input !px-0 text-center text-2xl font-bold !h-14" inputmode="numeric" maxlength="1" autocomplete="one-time-code"
                                           :id="'d' + i" @input="type($event, i)" @keydown.backspace="back($event, i)">
                                </template>
                            </div>
                            <div x-show="isNew" x-cloak>
                                <label class="label" for="name">Your name</label>
                                <input id="name" x-model="name" class="input" placeholder="{{ $isWalker ? 'Full name as on ID' : 'e.g. Priya Sharma' }}" maxlength="80">
                            </div>
                            <button class="btn w-full text-lg" :disabled="busy || otp.length < 6"><span x-show="!busy">Verify & continue</span><span x-show="busy" x-cloak>Checking…</span></button>
                            <p class="text-center text-sm muted">
                                <span x-show="timer > 0">Resend in <b x-text="timer"></b>s</span>
                                <button type="button" x-show="timer === 0" x-cloak class="underline font-bold" @click="send">Resend OTP</button>
                            </p>
                        </form>
                    </template>
                </div>
                <p class="text-center text-xs muted mt-5">By continuing you agree to our <a href="{{ route('public.terms') }}" class="underline">Terms</a> & <a href="{{ route('public.privacy') }}" class="underline">Privacy</a>.</p>
            </div>
        </div>
    </div>
    <x-slot:scripts>
    <script>
    function otpLogin(role) {
        return {
            role, step: 1, phone: '', otp: '', name: '', isNew: false, busy: false, timer: 0, t: null,
            async send() {
                this.phone = this.phone.replace(/\D/g, '').slice(-10);
                if (!/^[6-9]\d{9}$/.test(this.phone)) return toast('Enter a valid 10-digit mobile number', 'err');
                this.busy = true;
                try {
                    const r = await api('{{ route('otp.send') }}', { method: 'POST', body: { phone: this.phone, role } });
                    this.isNew = r.is_new; this.step = 2; this.otp = ''; this.startTimer();
                    this.$nextTick(() => document.getElementById('d0')?.focus());
                    toast('OTP sent 📲', 'ok');
                } catch (e) { toast(e.message, 'err'); }
                this.busy = false;
            },
            startTimer() { this.timer = 30; clearInterval(this.t); this.t = setInterval(() => { if (--this.timer <= 0) { this.timer = 0; clearInterval(this.t); } }, 1000); },
            collect() { this.otp = [...Array(6)].map((_, i) => document.getElementById('d' + i)?.value || '').join(''); },
            type(e, i) {
                e.target.value = e.target.value.replace(/\D/g, '').slice(-1);
                if (e.target.value && i < 5) document.getElementById('d' + (i + 1)).focus();
                this.collect();
                if (this.otp.length === 6 && !this.isNew) this.verify();
            },
            back(e, i) { if (!e.target.value && i > 0) document.getElementById('d' + (i - 1)).focus(); },
            paste(e) {
                const v = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                [...v].forEach((c, i) => { const el = document.getElementById('d' + i); if (el) el.value = c; });
                this.collect();
                if (this.otp.length === 6 && !this.isNew) this.verify();
            },
            async verify() {
                if (this.busy) return;
                if (this.isNew && this.name.trim().length < 2) return toast('Tell us your name 🙂', 'err');
                this.busy = true;
                try {
                    const r = await api('{{ route('otp.verify') }}', { method: 'POST', body: { phone: this.phone, otp: this.otp, role, name: this.name } });
                    confetti(40); setTimeout(() => location.href = r.redirect, 350);
                } catch (e) { toast(e.message, 'err'); this.busy = false; }
            },
        };
    }
    </script>
    </x-slot:scripts>
</x-layouts.shell>
