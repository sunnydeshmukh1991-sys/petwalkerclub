<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PetType;
use App\Services\BookingService;
use App\Services\Cashfree;
use App\Services\Pricing;
use App\Services\Settings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use RuntimeException;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        $pets = $request->user()->pets()->with('petType')->get();
        if ($pets->isEmpty()) return redirect()->route('owner.pets.create')->with('info', 'Add your pet first, then book a walk 🐶');
        return view('owner.book', [
            'pets' => $pets,
            'areas' => Area::active()->orderBy('city')->orderBy('name')->get(),
            'minH' => (int) Settings::num('min_hours') ?: 1,
            'maxH' => (int) Settings::num('max_hours') ?: 8,
            'daysAhead' => (int) Settings::num('schedule_days_ahead') ?: 14,
            'leadMin' => (int) Settings::num('instant_lead_minutes'),
            'tz' => Settings::get('timezone', 'Asia/Kolkata'),
        ]);
    }

    protected function parseSlot(Request $request): array
    {
        $request->validate([
            'pet_id' => 'required|integer', 'area_id' => 'required|integer',
            'type' => 'required|in:instant,scheduled', 'hours' => 'required|integer|min:1|max:24',
            'start_at' => 'required_if:type,scheduled|nullable|date',
        ]);
        $pet = $request->user()->pets()->findOrFail($request->pet_id);
        $area = Area::active()->findOrFail($request->area_id);
        $instant = $request->type === 'instant';
        $start = $instant ? now()->addMinutes((int) Settings::num('instant_lead_minutes'))
            : Carbon::parse($request->start_at, Settings::get('timezone', 'Asia/Kolkata'))->setTimezone(config('app.timezone'));
        return [$pet, $area, PetType::findOrFail($pet->pet_type_id), $start, (int) $request->hours, $instant];
    }

    /** AJAX: price quote + available walkers for the chosen slot. */
    public function quote(Request $request)
    {
        [$pet, $area, $type, $start, $hours, $instant] = $this->parseSlot($request);
        $q = Pricing::quote($area, $type, $start, $hours, $instant);
        $walkers = BookingService::availableWalkers($area->id, $type->id, $start, $hours, $instant)->limit(30)->get()
            ->map(fn ($w) => [
                'id' => $w->id, 'name' => $w->displayName(), 'initials' => $w->initials(), 'avatar' => $w->avatarUrl(),
                'rating' => $w->rating_avg, 'reviews' => $w->rating_count,
                'exp' => $w->walkerProfile->experience_years, 'bio' => str($w->walkerProfile->bio)->limit(90)->toString(),
                'online' => $w->walkerProfile->is_online,
            ]);
        $money = fn ($v) => Settings::money($v);
        return response()->json([
            'quote' => $q + ['fmt' => ['rate' => $money($q['hourly_rate']), 'subtotal' => $money($q['subtotal']), 'tax' => $money($q['tax']), 'total' => $money($q['total'])]],
            'walkers' => $walkers,
            'start_label' => $start->copy()->setTimezone(Settings::get('timezone', 'Asia/Kolkata'))->format('D, d M · h:i A'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pet_id' => 'required|integer', 'area_id' => 'required|integer',
            'type' => 'required|in:instant,scheduled', 'hours' => 'required|integer|min:1|max:24',
            'start_at' => 'required_if:type,scheduled|nullable|date',
            'walker_id' => 'nullable|integer', 'address' => 'required|string|max:500',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
            'instructions' => 'nullable|string|max:1000',
        ]);
        try {
            $b = BookingService::create($request->user(), $data);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json(['redirect' => route('owner.bookings.pay', $b)]);
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'upcoming');
        $q = $request->user()->ownerBookings()->with(['pet', 'walker', 'petType', 'area']);
        $tab === 'past' ? $q->whereIn('status', ['completed', 'cancelled'])->latest('start_at') : $q->whereNotIn('status', ['completed', 'cancelled'])->orderBy('start_at');
        return view('owner.bookings', ['bookings' => $q->paginate(12)->withQueryString(), 'tab' => $tab]);
    }

    protected function mine(Request $request, Booking $booking): Booking
    {
        abort_unless($booking->owner_id === $request->user()->id, 404);
        return $booking->load(['pet.petType', 'walker.walkerProfile', 'area', 'ratings']);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->mine($request, $booking);
        return view('owner.booking-show', ['b' => $booking, 'canRate' => $booking->canRate($request->user()), 'mapsKey' => Settings::get('google_maps_key')]);
    }

    public function live(Request $request, Booking $booking)
    {
        $this->mine($request, $booking);
        $p = $booking->walker?->walkerProfile;
        return response()->json([
            'status' => $booking->status, 'label' => $booking->statusLabel(),
            'walker' => $booking->walker ? ['name' => $booking->walker->displayName(), 'lat' => $p?->lat, 'lng' => $p?->lng, 'at' => $p?->location_at?->diffForHumans()] : null,
        ]);
    }

    public function pay(Request $request, Booking $booking)
    {
        $this->mine($request, $booking);
        if ($booking->payment_status === 'paid') return redirect()->route('owner.bookings.show', $booking);
        if ($booking->status !== 'pending_payment') return redirect()->route('owner.bookings.show', $booking)->with('error', 'This booking can no longer be paid.');
        try {
            $payment = Cashfree::createOrder($booking, route('owner.bookings.paid', $booking));
        } catch (RuntimeException $e) {
            return redirect()->route('owner.bookings.show', $booking)->with('error', $e->getMessage());
        }
        return view('owner.pay', ['b' => $booking, 'sessionId' => $payment->payment_session_id, 'mode' => Cashfree::jsMode()]);
    }

    public function paid(Request $request, Booking $booking)
    {
        $this->mine($request, $booking);
        $payment = Payment::where('booking_id', $booking->id)->where('order_id', (string) $request->query('order_id'))->first();
        if ($payment && $booking->payment_status !== 'paid') {
            try {
                $status = Cashfree::fetchStatus($payment);
            } catch (RuntimeException) {
                $status = 'UNKNOWN';
            }
            if ($status === 'PAID') {
                BookingService::markPaid($booking);
                return redirect()->route('owner.bookings.show', $booking)->with('success', 'Payment done! Finding your walker 🎉');
            }
            if (in_array($status, ['EXPIRED', 'TERMINATED'], true)) $payment->update(['status' => 'failed']);
            return redirect()->route('owner.bookings.show', $booking)->with('error', 'Payment not completed. You can try again.');
        }
        return redirect()->route('owner.bookings.show', $booking);
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->mine($request, $booking);
        $request->validate(['reason' => 'nullable|string|max:255']);
        try {
            $refund = BookingService::cancel($booking, 'owner', $request->reason);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Booking cancelled.'.($refund > 0 ? ' Refund of '.Settings::money($refund).' started (3–5 working days).' : ''));
    }

    public function rate(Request $request, Booking $booking)
    {
        $this->mine($request, $booking);
        $data = $request->validate(['stars' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:500']);
        try {
            BookingService::rate($booking, $request->user(), $data['stars'], $data['comment'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Thanks for rating! ⭐');
    }
}
