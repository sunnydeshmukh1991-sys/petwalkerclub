<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected function range(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        return [$from, $to];
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $all = Booking::whereBetween('created_at', [$from, $to]);
        $paid = (clone $all)->where('payment_status', 'paid');
        $completed = (clone $all)->where('status', 'completed');

        $daily = (clone $all)->get(['created_at', 'total', 'payment_status', 'status', 'platform_fee'])
            ->groupBy(fn ($b) => $b->created_at->toDateString());
        $series = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $rows = $daily[$d->toDateString()] ?? collect();
            $series[] = ['d' => $d->format('d M'), 'bookings' => $rows->count(), 'revenue' => round((float) $rows->where('payment_status', 'paid')->sum('total'))];
        }

        return view('admin.reports', [
            'from' => $from, 'to' => $to,
            'summary' => [
                'bookings' => (clone $all)->count(),
                'paid' => (clone $paid)->count(),
                'completed' => (clone $completed)->count(),
                'cancelled' => (clone $all)->where('status', 'cancelled')->count(),
                'gmv' => (clone $paid)->sum('total'),
                'commission' => (clone $paid)->where('status', '!=', 'cancelled')->sum('platform_fee'),
                'walker_earnings' => (clone $completed)->sum('walker_earning'),
                'refunded' => (clone $all)->where('payment_status', 'refunded')->count(),
                'hours' => (clone $completed)->sum('hours'),
                'new_owners' => User::where('role', 'owner')->whereBetween('created_at', [$from, $to])->count(),
                'new_walkers' => User::where('role', 'walker')->whereBetween('created_at', [$from, $to])->count(),
                'instant_share' => ($c = (clone $all)->count()) ? round((clone $all)->where('type', 'instant')->count() * 100 / $c) : 0,
            ],
            'series' => $series,
            'byArea' => Area::query()->withCount(['bookings as n' => fn ($q) => $q->whereBetween('created_at', [$from, $to])])
                ->withSum(['bookings as rev' => fn ($q) => $q->whereBetween('created_at', [$from, $to])->where('payment_status', 'paid')], 'total')
                ->orderByDesc('n')->limit(15)->get(),
            'topWalkers' => User::where('role', 'walker')
                ->withCount(['walkerBookings as n' => fn ($q) => $q->where('status', 'completed')->whereBetween('completed_at', [$from, $to])])
                ->withSum(['walkerBookings as earn' => fn ($q) => $q->where('status', 'completed')->whereBetween('completed_at', [$from, $to])], 'walker_earning')
                ->orderByDesc('n')->limit(10)->get()->where('n', '>', 0),
            'byPetType' => Booking::whereBetween('bookings.created_at', [$from, $to])->join('pet_types', 'pet_types.id', '=', 'bookings.pet_type_id')
                ->selectRaw('pet_types.name, pet_types.emoji, count(*) as n')->groupBy('pet_types.name', 'pet_types.emoji')->orderByDesc('n')->get(),
            'byHour' => (clone $all)->get(['start_at'])->groupBy(fn ($b) => (int) $b->start_at->copy()->setTimezone(\App\Services\Settings::get('timezone', 'Asia/Kolkata'))->format('G'))->map->count(),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = BookingController::filtered($request)->whereBetween('created_at', [$from, $to])->orderBy('id');
        $name = 'bookings_'.$from->format('Ymd').'_'.$to->format('Ymd').'.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Created', 'Start', 'Hours', 'Type', 'Area', 'Pet type', 'Owner', 'Owner phone', 'Walker', 'Walker phone', 'Status', 'Payment', 'Rate', 'Surge', 'Subtotal', 'Tax', 'Total', 'Commission', 'Walker earning', 'Paid out']);
            $rows->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $b) {
                    fputcsv($out, [$b->code, $b->created_at, $b->start_at, $b->hours, $b->type, $b->area?->name, $b->petType?->name, $b->owner?->name, $b->owner?->phone, $b->walker?->name, $b->walker?->phone, $b->status, $b->payment_status, $b->hourly_rate, $b->surge_multiplier, $b->subtotal, $b->tax, $b->total, $b->platform_fee, $b->walker_earning, $b->walker_paid_out ? 'yes' : 'no']);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
