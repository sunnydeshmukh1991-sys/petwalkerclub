<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\PetType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Cashfree;
use App\Services\Notifier;
use App\Services\OtpService;
use App\Services\Pricing;
use App\Services\Settings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** JSON API used by the Android app (Sanctum bearer tokens). */
class ApiController extends Controller
{
    // ---------- Serializers ----------
    public static function user(?User $u, bool $private = false): ?array
    {
        if (! $u) return null;
        $out = ['id' => $u->id, 'name' => $u->displayName(), 'initials' => $u->initials(), 'avatar' => $u->avatarUrl(), 'rating' => (float) $u->rating_avg, 'reviews' => $u->rating_count, 'role' => $u->role];
        if ($private) $out += ['phone' => $u->phone, 'email' => $u->email, 'raw_name' => $u->name];
        return $out;
    }

    public static function pet(Pet $p): array
    {
        return ['id' => $p->id, 'name' => $p->name, 'pet_type_id' => $p->pet_type_id, 'type' => $p->petType?->name, 'emoji' => $p->petType?->emoji, 'breed' => $p->breed, 'size' => $p->size, 'age' => $p->age, 'age_months' => $p->age_months, 'age_label' => $p->ageLabel(), 'notes' => $p->notes, 'photo' => $p->photoUrl(), 'has_vaccine_certificate' => $p->hasVaccine(), 'vaccine_uploaded_at' => $p->vaccine_uploaded_at?->toIso8601String()];
    }

    public static function booking(Booking $b, User $viewer): array
    {
        $isOwner = $viewer->id === $b->owner_id;
        $isWalker = $viewer->id === $b->walker_id;
        $wp = $b->walker?->walkerProfile;
        return [
            'code' => $b->code, 'type' => $b->type, 'status' => $b->status, 'status_label' => $b->statusLabel(), 'payment_status' => $b->payment_status,
            'start_at' => $b->start_at->toIso8601String(), 'start_label' => local_time($b->start_at), 'hours' => $b->hours,
            'area' => $b->area?->label(), 'pet' => $b->pet ? self::pet($b->pet) : null,
            'address' => ($isOwner || $isWalker) ? $b->address : null, 'lat' => ($isOwner || $isWalker) ? $b->lat : null, 'lng' => ($isOwner || $isWalker) ? $b->lng : null,
            'instructions' => $b->instructions,
            'hourly_rate' => $b->hourly_rate, 'surge_multiplier' => $b->surge_multiplier, 'subtotal' => $b->subtotal, 'tax' => $b->tax, 'total' => $b->total,
            'walker_earning' => $b->walker_earning,
            'start_otp' => $isOwner ? $b->start_otp : null,
            'owner' => self::user($b->owner) + ($isWalker && $b->isActive() ? ['phone' => $b->owner->phone] : []),
            'walker' => $b->walker ? self::user($b->walker) + (($isOwner && $b->isActive()) ? ['phone' => $b->walker->phone, 'lat' => $wp?->lat, 'lng' => $wp?->lng, 'location_at' => $wp?->location_at?->toIso8601String()] : []) : null,
            'distance_km' => round(($b->distance_m ?? 0) / 1000, 2),
            'search' => $isOwner ? $b->searchEstimate() : null,
            'can_cancel' => $isOwner && $b->canCancel(),
            'can_rate' => $b->canRate($viewer),
            'started_at' => $b->started_at?->toIso8601String(), 'completed_at' => $b->completed_at?->toIso8601String(),
            'ratings' => $b->ratings->map(fn ($r) => ['from' => $r->from_user_id === $b->owner_id ? 'owner' : 'walker', 'stars' => $r->stars, 'comment' => $r->comment]),
        ];
    }

    protected function fail(RuntimeException $e, int $code = 422)
    {
        return response()->json(['message' => $e->getMessage()], $code);
    }

    // ---------- Auth ----------
    public function sendOtp(Request $request)
    {
        return app(OtpLoginController::class)->send($request);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['phone' => 'required', 'otp' => 'required|digits:6', 'role' => 'required|in:owner,walker', 'name' => 'nullable|string|max:80', 'device' => 'nullable|string|max:60']);
        $phone = OtpService::normalizePhone($request->phone);
        if (! OtpService::verify($phone, $request->otp)) return response()->json(['message' => 'Wrong or expired OTP.'], 422);
        $user = OtpLoginController::findOrCreate($phone, $request->role, $request->name);
        if ($user->role !== $request->role || $user->isBanned()) return response()->json(['message' => 'This account cannot sign in here.'], 403);
        $user->update(['last_login_at' => now()]);
        return response()->json(['token' => $user->createToken($request->input('device', 'android'))->plainTextToken, 'user' => self::user($user, true), 'kyc_status' => $user->walkerProfile?->kyc_status]);
    }

    public function logout(Request $request)
    {
        $request->user()->update(['fcm_token' => null]);
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['ok' => true]);
    }

    public function me(Request $request)
    {
        $u = $request->user();
        return response()->json(['user' => self::user($u, true), 'kyc_status' => $u->walkerProfile?->kyc_status, 'is_online' => $u->walkerProfile?->is_online]);
    }

    public function updateMe(Request $request)
    {
        $u = $request->user();
        $d = $request->validate(['name' => 'required|string|max:80', 'email' => 'nullable|email|max:120|unique:users,email,'.$u->id, 'avatar' => 'nullable|image|max:4096']);
        if ($request->hasFile('avatar')) {
            if ($u->avatar) Storage::disk('public')->delete($u->avatar);
            $d['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }
        $u->update($d);
        return $this->me($request);
    }

    public function fcm(Request $request)
    {
        $request->validate(['token' => 'required|string|max:512']);
        $request->user()->update(['fcm_token' => $request->token]);
        return response()->json(['ok' => true]);
    }

    public function config()
    {
        return response()->json([
            'site_name' => Settings::get('site_name'), 'currency' => Settings::get('currency_symbol', '₹'), 'support_phone' => Settings::get('support_phone'),
            'maps_key' => Settings::get('google_maps_key'), 'cashfree_mode' => Cashfree::jsMode(),
            'min_hours' => (int) Settings::num('min_hours') ?: 1, 'max_hours' => (int) Settings::num('max_hours') ?: 8,
            'days_ahead' => (int) Settings::num('schedule_days_ahead') ?: 14, 'instant_lead_minutes' => (int) Settings::num('instant_lead_minutes'),
            'free_cancel_hours' => Settings::num('free_cancel_hours'), 'timezone' => Settings::get('timezone'),
            'pet_types' => PetType::active()->get(['id', 'name', 'emoji']),
            'areas' => Area::active()->orderBy('city')->orderBy('name')->get(['id', 'name', 'city', 'pincode', 'lat', 'lng']),
            'otp_test_mode' => OtpService::testMode(),
        ]);
    }

    public function notifications(Request $request)
    {
        $items = $request->user()->appNotifications()->latest()->limit(50)->get(['id', 'title', 'body', 'data', 'read_at', 'created_at']);
        $request->user()->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['data' => $items]);
    }

    // ---------- Owner ----------
    public function pets(Request $request)
    {
        return response()->json(['data' => $request->user()->pets()->with('petType')->get()->map(fn ($p) => self::pet($p))]);
    }

    public function savePet(Request $request, ?Pet $pet = null)
    {
        if ($pet?->exists) abort_unless($pet->owner_id === $request->user()->id, 404);
        $d = $request->validate(['name' => 'required|string|max:50', 'pet_type_id' => 'required|exists:pet_types,id', 'breed' => 'nullable|string|max:60', 'size' => 'required|in:small,medium,large', ...Pet::AGE_RULES, 'notes' => 'nullable|string|max:1000', 'photo' => 'nullable|image|max:4096', 'vaccine_certificate' => ($pet?->hasVaccine() ? 'nullable|' : 'required|').Pet::VACCINE_RULE], ['vaccine_certificate.required' => 'Please upload your pet\'s vaccination certificate.', 'vaccine_certificate.mimes' => 'Vaccination certificate must be a photo or a PDF.', 'vaccine_certificate.max' => 'Vaccination certificate must be under 6 MB.']);
        unset($d['vaccine_certificate']);
        if ($request->hasFile('photo')) {
            if ($pet?->photo) Storage::disk('public')->delete($pet->photo);
            $d['photo'] = $request->file('photo')->store('pets', 'public');
        }
        $pet = $pet?->exists ? tap($pet)->update($d) : $request->user()->pets()->create($d);
        if ($request->hasFile('vaccine_certificate')) $pet->storeVaccine($request->file('vaccine_certificate'));
        return response()->json(['pet' => self::pet($pet->load('petType'))]);
    }

    public function deletePet(Request $request, Pet $pet)
    {
        abort_unless($pet->owner_id === $request->user()->id, 404);
        if (Booking::where('pet_id', $pet->id)->exists()) return response()->json(['message' => 'Pets with bookings are kept for your history.'], 422);
        $pet->delete();
        return response()->json(['ok' => true]);
    }

    public function quote(Request $request)
    {
        $d = $request->validate(['pet_id' => 'required|integer', 'area_id' => 'required|integer', 'type' => 'required|in:instant,scheduled', 'hours' => 'required|integer|min:1|max:24', 'start_at' => 'required_if:type,scheduled|nullable|date']);
        $pet = $request->user()->pets()->findOrFail($d['pet_id']);
        $area = Area::active()->findOrFail($d['area_id']);
        $instant = $d['type'] === 'instant';
        $start = $instant ? now()->addMinutes((int) Settings::num('instant_lead_minutes')) : Carbon::parse($d['start_at'], Settings::get('timezone'))->setTimezone(config('app.timezone'));
        $type = PetType::findOrFail($pet->pet_type_id);
        return response()->json([
            'quote' => Pricing::quote($area, $type, $start, (int) $d['hours'], $instant),
            'start_label' => local_time($start),
            'walkers' => BookingService::availableWalkers($area->id, $type->id, $start, (int) $d['hours'], $instant)->limit(30)->get()
                ->map(fn ($w) => self::user($w) + ['experience' => $w->walkerProfile->experience_years, 'bio' => $w->walkerProfile->bio, 'online' => $w->walkerProfile->is_online]),
        ]);
    }

    public function ownerBookings(Request $request)
    {
        $q = $request->user()->ownerBookings()->with(['pet.petType', 'walker', 'owner', 'area', 'ratings']);
        $request->query('tab') === 'past' ? $q->whereIn('status', ['completed', 'cancelled'])->latest('start_at') : $q->whereNotIn('status', ['completed', 'cancelled'])->orderBy('start_at');
        $p = $q->paginate(20);
        return response()->json(['data' => collect($p->items())->map(fn ($b) => self::booking($b, $request->user())), 'has_more' => $p->hasMorePages()]);
    }

    public function createBooking(Request $request)
    {
        $d = $request->validate(['pet_id' => 'required|integer', 'area_id' => 'required|integer', 'type' => 'required|in:instant,scheduled', 'hours' => 'required|integer|min:1|max:24', 'start_at' => 'required_if:type,scheduled|nullable|date', 'walker_id' => 'nullable|integer', 'address' => 'required|string|max:500', 'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric', 'instructions' => 'nullable|string|max:1000']);
        try {
            $b = BookingService::create($request->user(), $d);
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }
        return response()->json(['booking' => self::booking($b->load(['pet.petType', 'owner', 'area', 'ratings']), $request->user())]);
    }

    protected function ownerBooking(Request $request, string $code): Booking
    {
        return Booking::where('code', $code)->where('owner_id', $request->user()->id)->with(['pet.petType', 'walker.walkerProfile', 'owner', 'area', 'ratings'])->firstOrFail();
    }

    public function ownerBooking_show(Request $request, string $code)
    {
        return response()->json(['booking' => self::booking($this->ownerBooking($request, $code), $request->user())]);
    }

    public function ownerLive(Request $request, string $code)
    {
        return response()->json(\App\Services\LiveTracking::payload($this->ownerBooking($request, $code), (int) $request->query('after', 0)));
    }

    public function pay(Request $request, string $code)
    {
        $b = $this->ownerBooking($request, $code);
        if ($b->status !== 'pending_payment') return response()->json(['message' => 'This booking is not awaiting payment.'], 422);
        try {
            $p = Cashfree::createOrder($b, route('owner.bookings.paid', $b));
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }
        return response()->json(['order_id' => $p->order_id, 'payment_session_id' => $p->payment_session_id, 'mode' => Cashfree::jsMode()]);
    }

    public function verifyPayment(Request $request, string $code)
    {
        $b = $this->ownerBooking($request, $code);
        if ($b->payment_status !== 'paid') {
            $p = Payment::where('booking_id', $b->id)->latest()->first();
            try {
                if ($p && Cashfree::fetchStatus($p) === 'PAID') BookingService::markPaid($b);
            } catch (RuntimeException $e) {
                return $this->fail($e);
            }
        }
        return response()->json(['booking' => self::booking($b->fresh(['pet.petType', 'walker.walkerProfile', 'owner', 'area', 'ratings']), $request->user())]);
    }

    public function cancel(Request $request, string $code)
    {
        $b = $this->ownerBooking($request, $code);
        try {
            $refund = BookingService::cancel($b, 'owner', $request->input('reason'));
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }
        return response()->json(['refund' => $refund, 'booking' => self::booking($b->fresh(['pet.petType', 'owner', 'area', 'ratings']), $request->user())]);
    }

    public function rate(Request $request, string $code)
    {
        $d = $request->validate(['stars' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:500']);
        $b = Booking::where('code', $code)->where(fn ($q) => $q->where('owner_id', $request->user()->id)->orWhere('walker_id', $request->user()->id))->firstOrFail();
        try {
            BookingService::rate($b, $request->user(), $d['stars'], $d['comment'] ?? null);
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }
        return response()->json(['ok' => true]);
    }

    // ---------- Walker ----------
    public function walkerProfile(Request $request)
    {
        $u = $request->user()->load(['walkerProfile', 'areas', 'petTypes']);
        $p = $u->walkerProfile;
        return response()->json([
            'user' => self::user($u, true),
            'profile' => $p->only(['bio', 'experience_years', 'gender', 'address', 'upi_id', 'id_type', 'kyc_status', 'kyc_note', 'is_online']) + [
                'dob' => $p->dob?->format('Y-m-d'), 'id_masked' => $p->maskedId(),
                'has_id_front' => (bool) $p->id_front, 'has_selfie' => (bool) $p->selfie,
            ],
            'area_ids' => $u->areas->pluck('id'), 'pet_type_ids' => $u->petTypes->pluck('id'),
        ]);
    }

    public function saveKyc(Request $request)
    {
        $result = app(\App\Http\Controllers\Walker\WalkerController::class)->persistKyc($request);
        $request->user()->unsetRelation('walkerProfile');
        return $this->walkerProfile($request)->setData(array_merge($this->walkerProfile($request)->getData(true), ['result' => $result]));
    }

    protected function approvedWalker(Request $request): ?\Illuminate\Http\JsonResponse
    {
        return $request->user()->walkerProfile?->kyc_status === 'approved' ? null : response()->json(['message' => 'Your KYC is not approved yet.'], 403);
    }

    public function walkerHome(Request $request)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $u = $request->user();
        $done = $u->walkerBookings()->where('status', 'completed');
        return response()->json([
            'is_online' => $u->walkerProfile->is_online,
            'open_requests' => BookingService::openRequestsFor($u)->count(),
            'stats' => [
                'today' => (float) (clone $done)->whereDate('completed_at', today())->sum('walker_earning'),
                'month' => (float) (clone $done)->where('completed_at', '>=', now()->startOfMonth())->sum('walker_earning'),
                'walks' => (clone $done)->count(),
                'pending_payout' => (float) (clone $done)->where('walker_paid_out', false)->sum('walker_earning'),
            ],
        ]);
    }

    public function online(Request $request)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $p = $request->user()->walkerProfile;
        $p->update(['is_online' => $request->has('online') ? $request->boolean('online') : ! $p->is_online]);
        return response()->json(['online' => $p->is_online]);
    }

    public function location(Request $request)
    {
        $d = $request->validate(\App\Services\LiveTracking::rules());
        $stored = \App\Services\LiveTracking::record($request->user(), $d);
        return response()->json(['ok' => true, 'stored' => $stored, 'tracking' => $request->user()->walkerBookings()->where('status', 'ongoing')->exists()]);
    }

    public function requests(Request $request)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $items = BookingService::openRequestsFor($request->user())->with(['owner', 'ratings'])->limit(50)->get();
        return response()->json(['data' => $items->map(fn ($b) => self::booking($b, $request->user()))]);
    }

    public function jobs(Request $request)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $q = $request->user()->walkerBookings()->with(['pet.petType', 'owner', 'walker', 'area', 'ratings']);
        $request->query('tab') === 'past' ? $q->whereIn('status', ['completed', 'cancelled'])->latest('start_at') : $q->whereIn('status', ['accepted', 'ongoing'])->orderBy('start_at');
        $p = $q->paginate(20);
        return response()->json(['data' => collect($p->items())->map(fn ($b) => self::booking($b, $request->user())), 'has_more' => $p->hasMorePages()]);
    }

    public function job(Request $request, string $code)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $b = Booking::where('code', $code)->with(['pet.petType', 'owner', 'walker', 'area', 'ratings'])->firstOrFail();
        $open = BookingService::openRequestsFor($request->user())->whereKey($b->id)->exists();
        abort_unless($b->walker_id === $request->user()->id || $open, 404);
        return response()->json(['booking' => self::booking($b, $request->user()), 'is_open' => $open]);
    }

    public function jobAction(Request $request, string $code, string $action)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $b = Booking::where('code', $code)->firstOrFail();
        $u = $request->user();
        try {
            match ($action) {
                'accept' => BookingService::accept($b, $u),
                'decline' => BookingService::decline($b, $u),
                'start' => BookingService::start($b, $u, (string) $request->input('otp')),
                'complete' => BookingService::complete($b, $u),
                'release' => BookingService::release($b, $u),
            };
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }
        return response()->json(['ok' => true, 'booking' => self::booking($b->fresh(['pet.petType', 'owner', 'walker', 'area', 'ratings']), $u)]);
    }

    public function earnings(Request $request)
    {
        if ($r = $this->approvedWalker($request)) return $r;
        $q = $request->user()->walkerBookings()->where('status', 'completed');
        return response()->json([
            'total' => (float) (clone $q)->sum('walker_earning'),
            'pending' => (float) (clone $q)->where('walker_paid_out', false)->sum('walker_earning'),
            'rows' => (clone $q)->with('pet')->latest('completed_at')->limit(100)->get()->map(fn ($b) => ['code' => $b->code, 'pet' => $b->pet->name, 'date' => local_time($b->completed_at, 'd M Y'), 'hours' => $b->hours, 'amount' => $b->walker_earning, 'paid_out' => $b->walker_paid_out]),
        ]);
    }
}
