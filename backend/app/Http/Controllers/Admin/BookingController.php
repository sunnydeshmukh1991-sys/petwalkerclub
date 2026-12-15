<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Cashfree;
use App\Services\Notifier;
use App\Services\Settings;
use Illuminate\Http\Request;
use RuntimeException;

class BookingController extends Controller
{
    public static function filtered(Request $request)
    {
        $q = Booking::with(['owner', 'walker', 'pet', 'petType', 'area']);
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('code', 'like', "%$s%")
                ->orWhereHas('owner', fn ($o) => $o->where('phone', 'like', "%$s%")->orWhere('name', 'like', "%$s%"))
                ->orWhereHas('walker', fn ($o) => $o->where('phone', 'like', "%$s%")->orWhere('name', 'like', "%$s%")));
        }
        foreach (['status', 'payment_status', 'area_id', 'type'] as $f) {
            if ($request->filled($f)) $q->where($f, $request->query($f));
        }
        if ($request->filled('from')) $q->whereDate('start_at', '>=', $request->query('from'));
        if ($request->filled('to')) $q->whereDate('start_at', '<=', $request->query('to'));
        return $q;
    }

    public function index(Request $request)
    {
        return view('admin.bookings.index', [
            'bookings' => self::filtered($request)->latest()->paginate(25)->withQueryString(),
            'areas' => Area::orderBy('name')->get(),
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['owner', 'walker.walkerProfile', 'pet.petType', 'area', 'payments', 'ratings.from', 'preferredWalker']);
        $candidates = in_array($booking->status, ['searching', 'accepted'], true)
            ? BookingService::availableWalkers($booking->area_id, $booking->pet_type_id, $booking->start_at, $booking->hours, false)->limit(50)->get()
            : collect();
        return view('admin.bookings.show', ['b' => $booking, 'candidates' => $candidates]);
    }

    public function cancel(Request $request, Booking $booking)
    {
        $d = $request->validate(['reason' => 'required|string|max:255', 'refund' => 'nullable|numeric|min:0']);
        try {
            $refund = BookingService::cancel($booking, 'admin', $d['reason'], $request->filled('refund') ? (float) $d['refund'] : null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Booking cancelled. Refund: '.Settings::money($refund));
    }

    public function assign(Request $request, Booking $booking)
    {
        $d = $request->validate(['walker_id' => 'required|exists:users,id']);
        if (! in_array($booking->status, ['searching', 'accepted'], true)) return back()->with('error', 'Only open or assigned bookings can be reassigned.');
        $w = User::bookableWalkers()->findOrFail($d['walker_id']);
        $old = $booking->walker;
        $booking->update(['walker_id' => $w->id, 'status' => 'accepted', 'accepted_at' => now()]);
        if ($old && $old->id !== $w->id) Notifier::notify($old, 'Walk reassigned', "Walk {$booking->code} was reassigned by admin.");
        Notifier::notify($w, 'New walk assigned 📋', "Admin assigned you walk {$booking->code}.", ['url' => route('walker.jobs.show', $booking)]);
        Notifier::notify($booking->owner, 'Walker assigned 🐕', $w->displayName()." will walk {$booking->pet->name}. Your start OTP is {$booking->start_otp}.");
        return back()->with('success', 'Walker assigned.');
    }

    public function status(Request $request, Booking $booking)
    {
        $d = $request->validate(['status' => 'required|in:ongoing,completed']);
        if (! $booking->walker_id) return back()->with('error', 'Assign a walker first.');
        $booking->update(['status' => $d['status']] + ($d['status'] === 'completed' ? ['completed_at' => now()] : ['started_at' => now()]));
        return back()->with('success', 'Status updated.');
    }

    public function verifyPayment(Booking $booking)
    {
        $p = $booking->payments()->latest()->first();
        if (! $p) return back()->with('error', 'No payment attempt found.');
        try {
            $s = Cashfree::fetchStatus($p);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($s === 'PAID') BookingService::markPaid($booking);
        return back()->with('info', 'Gateway status: '.$s);
    }

    public function payout(Booking $booking)
    {
        $booking->update(['walker_paid_out' => ! $booking->walker_paid_out]);
        return back()->with('success', 'Payout status updated.');
    }
}
