@php($st = $p->kyc_status)
@php($lockId = in_array($st, ['pending', 'approved']))
<x-layouts.app title="Profile & KYC" role="walker">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-3xl font-bold mb-4">Profile & KYC 🪪</h1>
        @if($st === 'pending')
            <div class="card bg-sun! text-ink p-5 mb-5 flex gap-3 items-center"><span class="text-4xl floaty">⏳</span><div><b class="font-display text-lg">KYC under review</b><p>Usually done within 24 hours. We'll notify you.</p></div></div>
        @elseif($st === 'rejected')
            <div class="card bg-pink! text-ink p-5 mb-5"><b class="font-display text-lg">KYC needs changes</b><p>{{ $p->kyc_note }}</p><p class="text-sm mt-1">Fix the details below and submit again.</p></div>
        @elseif($st === 'approved')
            <div class="card bg-mint! text-white p-5 mb-5 flex gap-3 items-center"><span class="text-4xl">✅</span><div><b class="font-display text-lg">You're verified!</b><p>You can go online and accept walks.</p></div></div>
        @else
            <div class="card-flat p-5 mb-5"><b class="font-display text-lg">Almost there! 🎉</b><p class="muted">Fill your profile and upload ID to get approved.</p></div>
        @endif

        <form method="POST" enctype="multipart/form-data" class="space-y-5" x-data="{ prev: @js($u->avatarUrl()) }">
            @csrf
            <section class="card p-5 md:p-6 space-y-4">
                <h2 class="text-xl font-bold">About you</h2>
                <div class="flex items-center gap-4">
                    <label class="avatar size-24 cursor-pointer text-3xl" title="Profile photo">
                        <template x-if="prev"><img :src="prev" alt=""></template><span x-show="!prev">📷</span>
                        <input type="file" name="avatar" accept="image/*" class="hidden" @change="prev = URL.createObjectURL($event.target.files[0])">
                    </label>
                    <p class="muted text-sm">A clear, friendly photo. Pet parents see this. 😊</p>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="label" for="name">Full name (as on ID)</label><input id="name" name="name" class="input" value="{{ old('name', $u->name) }}" required maxlength="80"></div>
                    <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" class="input" value="{{ old('email', $u->email) }}" maxlength="120"></div>
                    <div><label class="label" for="dob">Date of birth</label><input id="dob" name="dob" type="date" class="input" value="{{ old('dob', $p->dob?->format('Y-m-d')) }}" required max="{{ now()->subYears(18)->format('Y-m-d') }}"></div>
                    <div><label class="label" for="gender">Gender</label><select id="gender" name="gender" class="input"><option value="">Prefer not to say</option>@foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l)<option value="{{ $k }}" @selected(old('gender', $p->gender) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div><label class="label" for="exp">Experience with pets (years)</label><input id="exp" name="experience_years" type="number" min="0" max="50" class="input" value="{{ old('experience_years', $p->experience_years) }}" required></div>
                    <div><label class="label" for="upi">UPI ID (for payouts)</label><input id="upi" name="upi_id" class="input" value="{{ old('upi_id', $p->upi_id) }}" placeholder="name@okhdfcbank"></div>
                </div>
                <div><label class="label" for="bio">Short bio</label><textarea id="bio" name="bio" class="input" maxlength="600" required placeholder="I grew up with two indies and love long walks…">{{ old('bio', $p->bio) }}</textarea></div>
                <div><label class="label" for="address">Home address</label><textarea id="address" name="address" class="input" maxlength="500" required>{{ old('address', $p->address) }}</textarea></div>
            </section>

            <section class="card p-5 md:p-6 space-y-4">
                <h2 class="text-xl font-bold">Where & what you walk</h2>
                <div><span class="label">Areas you serve</span>
                    <div class="flex flex-wrap gap-2">
                        @forelse($areas as $a)
                            <label><input type="checkbox" name="areas[]" value="{{ $a->id }}" class="sr-only" @checked(in_array($a->id, old('areas', $u->areas->pluck('id')->all())))><span class="chip">📍 {{ $a->name }}, {{ $a->city }}</span></label>
                        @empty <p class="muted">No areas are open yet.</p> @endforelse
                    </div>
                </div>
                <div><span class="label">Pets you can handle</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach($types as $t)
                            <label><input type="checkbox" name="pet_types[]" value="{{ $t->id }}" class="sr-only" @checked(in_array($t->id, old('pet_types', $u->petTypes->pluck('id')->all())))><span class="chip">{{ $t->emoji }} {{ $t->name }}</span></label>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="card p-5 md:p-6 space-y-4">
                <h2 class="text-xl font-bold">Identity verification 🔒</h2>
                @if($lockId)
                    <p class="muted">ID submitted: <b>{{ str_replace('_', ' ', ucfirst($p->id_type)) }}</b> {{ $p->maskedId() }}. Contact support to change it.</p>
                @else
                    <p class="muted text-sm">Documents are stored privately and only seen by our verification team.</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div><label class="label" for="id_type">ID type</label><select id="id_type" name="id_type" class="input" required>@foreach(['aadhaar' => 'Aadhaar', 'pan' => 'PAN', 'driving_licence' => 'Driving licence', 'voter_id' => 'Voter ID', 'passport' => 'Passport'] as $k => $l)<option value="{{ $k }}" @selected(old('id_type', $p->id_type) === $k)>{{ $l }}</option>@endforeach</select></div>
                        <div><label class="label" for="id_number">ID number</label><input id="id_number" name="id_number" class="input" value="{{ old('id_number') }}" required maxlength="30" placeholder="{{ $p->id_number ? 'Re-enter: '.$p->maskedId() : '' }}"></div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        @foreach(['id_front' => ['ID front', true], 'id_back' => ['ID back (optional)', false], 'selfie' => ['Selfie holding ID', true]] as $f => [$l, $req])
                            <label class="card-flat border-dashed! p-4 text-center cursor-pointer hover:-translate-y-1 transition block" x-data="{ n: '' }">
                                <span class="text-3xl">{{ $f === 'selfie' ? '🤳' : '🪪' }}</span>
                                <b class="block font-display mt-1">{{ $l }}</b>
                                <span class="text-xs muted block truncate" x-text="n || '{{ $p->$f ? 'Uploaded ✔ (tap to replace)' : 'Tap to upload' }}'"></span>
                                <input type="file" name="{{ $f }}" accept="image/*" class="hidden" @if($req && !$p->$f) required @endif @change="n = $event.target.files[0]?.name">
                            </label>
                        @endforeach
                    </div>
                @endif
            </section>
            <button class="btn w-full text-lg">{{ in_array($st, ['incomplete', 'rejected']) ? 'Submit for verification 🚀' : 'Save profile' }}</button>
        </form>
    </div>
</x-layouts.app>
