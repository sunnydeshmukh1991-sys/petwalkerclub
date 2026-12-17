<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function owners(Request $request)
    {
        $q = User::where('role', 'owner')->withCount(['ownerBookings', 'pets']);
        $this->search($q, $request);
        return view('admin.users.owners', ['users' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function walkers(Request $request)
    {
        $q = User::where('role', 'walker')->with(['walkerProfile', 'areas'])->withCount(['walkerBookings as walks_count' => fn ($b) => $b->where('status', 'completed')]);
        $this->search($q, $request);
        if ($request->filled('kyc')) $q->whereHas('walkerProfile', fn ($p) => $p->where('kyc_status', $request->kyc));
        if ($request->filled('area_id')) $q->whereHas('areas', fn ($a) => $a->where('areas.id', $request->area_id));
        return view('admin.users.walkers', ['users' => $q->latest()->paginate(25)->withQueryString(), 'areas' => Area::orderBy('name')->get()]);
    }

    protected function search($q, Request $request): void
    {
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
        }
        if ($request->filled('status')) $q->where('status', $request->status);
    }

    public function showWalker(User $user)
    {
        abort_unless($user->isWalker(), 404);
        $user->load(['walkerProfile', 'areas', 'petTypes']);
        return view('admin.users.walker-show', [
            'u' => $user, 'p' => $user->walkerProfile,
            'bookings' => $user->walkerBookings()->with(['pet', 'owner'])->latest('start_at')->limit(15)->get(),
            'ratings' => $user->ratingsReceived()->with('from')->latest()->limit(10)->get(),
            'earned' => $user->walkerBookings()->where('status', 'completed')->sum('walker_earning'),
            'unpaid' => $user->walkerBookings()->where('status', 'completed')->where('walker_paid_out', false)->sum('walker_earning'),
        ]);
    }

    public function showOwner(User $user)
    {
        abort_unless($user->isOwner(), 404);
        return view('admin.users.owner-show', [
            'u' => $user->load('pets.petType'),
            'bookings' => $user->ownerBookings()->with(['pet', 'walker'])->latest('start_at')->limit(20)->get(),
            'ratings' => $user->ratingsReceived()->with('from')->latest()->limit(10)->get(),
            'spent' => $user->ownerBookings()->where('payment_status', 'paid')->sum('total'),
        ]);
    }

    public function kycDoc(User $user, string $doc)
    {
        abort_unless(in_array($doc, ['id_front', 'id_back', 'selfie'], true), 404);
        $path = $user->walkerProfile?->$doc;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, no-store']);
    }

    public function petVaccine(\App\Models\Pet $pet)
    {
        return \App\Http\Controllers\Owner\OwnerController::sendVaccine($pet);
    }

    public function kyc(Request $request, User $user)
    {
        $d = $request->validate(['decision' => 'required|in:approved,rejected', 'note' => 'required_if:decision,rejected|nullable|string|max:255']);
        $user->walkerProfile->update(['kyc_status' => $d['decision'], 'kyc_note' => $d['note'] ?? null, 'kyc_reviewed_at' => now()] + ($d['decision'] === 'rejected' ? ['is_online' => false] : []));
        $d['decision'] === 'approved'
            ? Notifier::notify($user, 'KYC approved 🎉', 'You can now go online and start getting walk requests!', ['url' => route('walker.home')])
            : Notifier::notify($user, 'KYC needs changes', 'Reason: '.$d['note'].'. Please update and resubmit.', ['url' => route('walker.kyc')]);
        return back()->with('success', 'KYC '.$d['decision'].'.');
    }

    public function ban(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);
        $d = $request->validate(['reason' => 'nullable|string|max:255']);
        if ($user->isBanned()) {
            $user->update(['status' => 'active', 'ban_reason' => null]);
            return back()->with('success', 'User re-activated.');
        }
        $user->update(['status' => 'banned', 'ban_reason' => $d['reason'] ?? null]);
        $user->tokens()->delete();
        $user->walkerProfile?->update(['is_online' => false]);
        return back()->with('success', 'User banned.');
    }

    /** Live map of walkers who are online or on a walk right now. */
    public function liveWalkers(Request $request)
    {
        $data = self::liveData();
        if ($request->expectsJson()) return response()->json($data);
        return view('admin.users.live', $data + [
            'mapsKey' => \App\Services\Settings::get('google_maps_key'),
            'center' => ['lat' => (float) \App\Services\Settings::get('default_map_lat', 19.076), 'lng' => (float) \App\Services\Settings::get('default_map_lng', 72.8777)],
        ]);
    }

    public static function liveData(): array
    {
        $active = \App\Models\Booking::whereIn('status', ['accepted', 'ongoing'])->whereNotNull('walker_id')
            ->with(['pet', 'owner', 'area'])->get()->keyBy('walker_id');

        $walkers = User::where('role', 'walker')->where('status', 'active')
            ->whereHas('walkerProfile', fn ($q) => $q->where('kyc_status', 'approved'))
            ->where(fn ($q) => $q->whereHas('walkerProfile', fn ($w) => $w->where('is_online', true))->orWhereIn('id', $active->keys()))
            ->with(['walkerProfile', 'areas'])->get();

        $rows = $walkers->map(function (User $u) use ($active) {
            $p = $u->walkerProfile;
            $b = $active->get($u->id);
            $secs = $p->location_at ? (int) abs(now()->diffInSeconds($p->location_at)) : null;
            return [
                'id' => $u->id,
                'name' => $u->displayName(),
                'phone' => $u->phone,
                'rating' => $u->rating_count ? round($u->rating_avg, 1) : null,
                'areas' => $u->areas->map->label()->implode(' · '),
                'lat' => $p->lat, 'lng' => $p->lng,
                'seen' => $p->location_at ? $p->location_at->diffForHumans() : 'never',
                'stale' => $secs === null || $secs > 600,
                'state' => $b ? ($b->status === 'ongoing' ? 'walking' : 'heading') : 'free',
                'booking' => $b ? ['code' => $b->code, 'pet' => $b->pet?->name, 'owner' => $b->owner?->displayName(), 'url' => route('admin.bookings.show', $b)] : null,
                'url' => route('admin.walkers.show', $u),
            ];
        })->sortBy(fn ($r) => [$r['state'] === 'free' ? 1 : 0, $r['stale'] ? 1 : 0, $r['name']])->values();

        return [
            'walkers' => $rows,
            'counts' => [
                'total' => $rows->count(),
                'free' => $rows->where('state', 'free')->count(),
                'walking' => $rows->where('state', 'walking')->count(),
                'heading' => $rows->where('state', 'heading')->count(),
                'no_gps' => $rows->where('stale', true)->count(),
            ],
            'updated' => local_time(now(), 'h:i:s A'),
        ];
    }
}
