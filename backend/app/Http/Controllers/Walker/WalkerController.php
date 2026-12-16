<?php

namespace App\Http\Controllers\Walker;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Booking;
use App\Models\PetType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Notifier;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WalkerController extends Controller
{
    protected function approved(Request $request)
    {
        $p = $request->user()->walkerProfile;
        if (! $p || $p->kyc_status !== 'approved') abort(redirect()->route('walker.kyc')->with('info', 'Finish KYC and wait for approval to get bookings.'));
        return $p;
    }

    public function home(Request $request)
    {
        $u = $request->user();
        if ($u->walkerProfile->kyc_status !== 'approved') return redirect()->route('walker.kyc');
        $done = $u->walkerBookings()->where('status', 'completed');
        return view('walker.home', [
            'p' => $u->walkerProfile,
            'openCount' => BookingService::openRequestsFor($u)->count(),
            'upcoming' => $u->walkerBookings()->whereIn('status', ['accepted', 'ongoing'])->with(['pet', 'petType', 'area', 'owner'])->orderBy('start_at')->get(),
            'stats' => [
                'today' => (clone $done)->whereDate('completed_at', today())->sum('walker_earning'),
                'month' => (clone $done)->where('completed_at', '>=', now()->startOfMonth())->sum('walker_earning'),
                'walks' => (clone $done)->count(),
                'pending_payout' => (clone $done)->where('walker_paid_out', false)->sum('walker_earning'),
            ],
        ]);
    }

    public function kyc(Request $request)
    {
        $u = $request->user()->load('areas', 'petTypes');
        return view('walker.kyc', [
            'u' => $u, 'p' => $u->walkerProfile,
            'areas' => Area::active()->orderBy('city')->orderBy('name')->get(),
            'types' => PetType::active()->get(),
        ]);
    }

    public function saveKyc(Request $request)
    {
        return $this->persistKyc($request) === 'submitted'
            ? redirect()->route('walker.kyc')->with('success', 'KYC submitted! We\'ll review it soon 🙌')
            : redirect()->route('walker.kyc')->with('success', 'Profile updated.');
    }

    /** Validates and saves profile + KYC. Shared by the website and the app API. */
    public function persistKyc(Request $request): string
    {
        $u = $request->user();
        $p = $u->walkerProfile;
        $locked = $p->kyc_status === 'pending';
        $need = fn ($field) => $p->$field ? 'nullable' : 'required';
        $rules = [
            'name' => 'required|string|max:80',
            'email' => 'nullable|email|max:120|unique:users,email,'.$u->id,
            'avatar' => ($u->avatar ? 'nullable' : 'required').'|image|max:4096',
            'bio' => 'required|string|max:600',
            'experience_years' => 'required|integer|min:0|max:50',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'required|date|before:-18 years',
            'address' => 'required|string|max:500',
            'upi_id' => ['nullable', 'regex:/^[\w.\-]{2,256}@[a-zA-Z]{2,64}$/'],
            'areas' => 'required|array|min:1', 'areas.*' => 'exists:areas,id',
            'pet_types' => 'required|array|min:1', 'pet_types.*' => 'exists:pet_types,id',
        ];
        if (! $locked && $p->kyc_status !== 'approved') {
            $rules += [
                'id_type' => 'required|in:aadhaar,pan,driving_licence,voter_id,passport',
                'id_number' => 'required|string|max:30',
                'id_front' => $need('id_front').'|image|max:6144',
                'id_back' => 'nullable|image|max:6144',
                'selfie' => $need('selfie').'|image|max:6144',
            ];
        }
        $d = $request->validate($rules, ['dob.before' => 'You must be at least 18 years old.']);

        if ($request->hasFile('avatar')) {
            if ($u->avatar) Storage::disk('public')->delete($u->avatar);
            $u->avatar = $request->file('avatar')->store('avatars', 'public');
        }
        $u->fill(['name' => $d['name'], 'email' => $d['email'] ?? null])->save();
        $u->areas()->sync($d['areas']);
        $u->petTypes()->sync($d['pet_types']);

        $profile = collect($d)->only(['bio', 'experience_years', 'gender', 'dob', 'address', 'upi_id', 'id_type', 'id_number'])->all();
        foreach (['id_front', 'id_back', 'selfie'] as $f) {
            if ($request->hasFile($f) && isset($rules[$f])) {
                if ($p->$f) Storage::disk('local')->delete($p->$f);
                $profile[$f] = $request->file($f)->store('kyc/'.$u->id, 'local'); // private disk
            }
        }
        if (in_array($p->kyc_status, ['incomplete', 'rejected'], true)) {
            $profile += ['kyc_status' => 'pending', 'kyc_submitted_at' => now(), 'kyc_note' => null];
        }
        $p->update($profile);

        if (($profile['kyc_status'] ?? null) === 'pending') {
            Notifier::many(User::where('role', 'admin')->get(), 'New KYC to review', $u->displayName().' submitted KYC.', ['url' => route('admin.walkers.show', $u)]);
            return 'submitted';
        }
        return 'updated';
    }

    public function toggleOnline(Request $request)
    {
        $p = $this->approved($request);
        $p->update(['is_online' => ! $p->is_online]);
        return $request->expectsJson() ? response()->json(['online' => $p->is_online]) : back();
    }

    public function location(Request $request)
    {
        $d = $request->validate(\App\Services\LiveTracking::rules());
        $stored = \App\Services\LiveTracking::record($request->user(), $d);
        return response()->json(['ok' => true, 'stored' => $stored, 'tracking' => $request->user()->walkerBookings()->where('status', 'ongoing')->exists()]);
    }

    public function requests(Request $request)
    {
        $this->approved($request);
        $items = BookingService::openRequestsFor($request->user())->limit(50)->get();
        if ($request->expectsJson()) return response()->json(['count' => $items->count()]);
        return view('walker.requests', ['items' => $items]);
    }

    public function jobs(Request $request)
    {
        $this->approved($request);
        $tab = $request->query('tab', 'upcoming');
        $q = $request->user()->walkerBookings()->with(['pet', 'petType', 'area', 'owner']);
        $tab === 'past' ? $q->whereIn('status', ['completed', 'cancelled'])->latest('start_at') : $q->whereIn('status', ['accepted', 'ongoing'])->orderBy('start_at');
        return view('walker.jobs', ['jobs' => $q->paginate(15)->withQueryString(), 'tab' => $tab]);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->approved($request);
        $u = $request->user();
        $isOpen = BookingService::openRequestsFor($u)->whereKey($booking->id)->exists();
        abort_unless($booking->walker_id === $u->id || $isOpen, 404);
        $booking->load(['pet.petType', 'owner', 'area', 'ratings']);
        return view('walker.job-show', ['b' => $booking, 'isOpen' => $isOpen, 'canRate' => $booking->canRate($u), 'mapsKey' => Settings::get('google_maps_key')]);
    }

    public function action(Request $request, Booking $booking, string $action)
    {
        $this->approved($request);
        $u = $request->user();
        try {
            $msg = match ($action) {
                'accept' => (BookingService::accept($booking, $u) ? 'Walk accepted! 🎉' : ''),
                'decline' => (BookingService::decline($booking, $u) ?? 'Request hidden.'),
                'start' => (BookingService::start($booking, $u, (string) $request->input('otp')) ? 'Walk started. Have fun! 🦮' : ''),
                'complete' => (BookingService::complete($booking, $u) ? 'Walk completed. Great job! 🏆' : ''),
                'release' => (BookingService::release($booking, $u) ?? 'Walk released.'),
                default => abort(404),
            };
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($action === 'decline') return redirect()->route('walker.requests')->with('success', $msg);
        if ($action === 'release') return redirect()->route('walker.jobs')->with('success', $msg);
        return redirect()->route('walker.jobs.show', $booking)->with('success', $msg);
    }

    public function rate(Request $request, Booking $booking)
    {
        abort_unless($booking->walker_id === $request->user()->id, 404);
        $d = $request->validate(['stars' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:500']);
        try {
            BookingService::rate($booking, $request->user(), $d['stars'], $d['comment'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Thanks for rating! ⭐');
    }

    public function earnings(Request $request)
    {
        $this->approved($request);
        $q = $request->user()->walkerBookings()->where('status', 'completed');
        return view('walker.earnings', [
            'rows' => (clone $q)->with('pet')->latest('completed_at')->paginate(20),
            'total' => (clone $q)->sum('walker_earning'),
            'pending' => (clone $q)->where('walker_paid_out', false)->sum('walker_earning'),
        ]);
    }
}
