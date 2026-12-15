<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Models\WalkerProfile;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $paid = Booking::where('payment_status', 'paid');
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $byDay = Booking::where('payment_status', 'paid')->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->get(['created_at', 'total'])->groupBy(fn ($b) => $b->created_at->toDateString());

        return view('admin.dashboard', [
            'kpi' => [
                'revenue_today' => (clone $paid)->whereDate('created_at', today())->sum('total'),
                'revenue_month' => (clone $paid)->where('created_at', '>=', now()->startOfMonth())->sum('total'),
                'commission_month' => (clone $paid)->where('created_at', '>=', now()->startOfMonth())->sum('platform_fee'),
                'live' => Booking::whereIn('status', ['searching', 'accepted', 'ongoing'])->count(),
                'searching' => Booking::where('status', 'searching')->count(),
                'owners' => User::where('role', 'owner')->count(),
                'walkers' => User::bookableWalkers()->count(),
                'online' => WalkerProfile::where('is_online', true)->where('kyc_status', 'approved')->count(),
                'kyc_pending' => WalkerProfile::where('kyc_status', 'pending')->count(),
            ],
            'chart' => $days->map(fn ($d) => ['d' => \Carbon\Carbon::parse($d)->format('d M'), 'v' => round((float) ($byDay[$d] ?? collect())->sum('total'))]),
            'latest' => Booking::with(['owner', 'walker', 'pet', 'area'])->latest()->limit(8)->get(),
        ]);
    }
}
