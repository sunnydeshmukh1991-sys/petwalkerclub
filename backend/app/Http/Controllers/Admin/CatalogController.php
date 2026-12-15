<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Booking;
use App\Models\PetType;
use App\Models\SurgeRule;
use Illuminate\Http\Request;

/** Areas, pet types and surge rules. */
class CatalogController extends Controller
{
    public function areas()
    {
        return view('admin.areas', ['items' => Area::withCount('walkers')->orderBy('city')->orderBy('name')->get()]);
    }

    public function saveArea(Request $request, ?Area $area = null)
    {
        $d = $request->validate([
            'name' => 'required|string|max:80', 'city' => 'required|string|max:80', 'pincode' => 'nullable|string|max:10',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
            'radius_km' => 'required|numeric|min:0.5|max:100', 'hourly_rate' => 'nullable|numeric|min:0',
        ]);
        $d['is_active'] = $request->boolean('is_active');
        $area?->exists ? $area->update($d) : Area::create($d);
        return back()->with('success', 'Area saved.');
    }

    public function deleteArea(Area $area)
    {
        if (Booking::where('area_id', $area->id)->exists()) {
            $area->update(['is_active' => false]);
            return back()->with('info', 'Area has bookings, so it was deactivated instead of deleted.');
        }
        $area->delete();
        return back()->with('success', 'Area deleted.');
    }

    public function petTypes()
    {
        return view('admin.pet-types', ['items' => PetType::orderBy('sort')->orderBy('name')->get()]);
    }

    public function savePetType(Request $request, ?PetType $petType = null)
    {
        $d = $request->validate(['name' => 'required|string|max:40', 'emoji' => 'required|string|max:16', 'extra_per_hour' => 'required|numeric|min:0', 'sort' => 'nullable|integer|min:0']);
        $d['is_active'] = $request->boolean('is_active');
        $d['sort'] = $d['sort'] ?? 0;
        $petType?->exists ? $petType->update($d) : PetType::create($d);
        return back()->with('success', 'Pet type saved.');
    }

    public function deletePetType(PetType $petType)
    {
        if (Booking::where('pet_type_id', $petType->id)->exists() || \App\Models\Pet::where('pet_type_id', $petType->id)->exists()) {
            $petType->update(['is_active' => false]);
            return back()->with('info', 'In use, so it was deactivated instead of deleted.');
        }
        $petType->delete();
        return back()->with('success', 'Pet type deleted.');
    }

    public function surge()
    {
        return view('admin.surge', ['items' => SurgeRule::with('area')->latest()->get(), 'areas' => Area::orderBy('name')->get()]);
    }

    public function saveSurge(Request $request, ?SurgeRule $surge = null)
    {
        $d = $request->validate([
            'name' => 'required|string|max:80', 'area_id' => 'nullable|exists:areas,id',
            'days' => 'nullable|array', 'days.*' => 'integer|between:0,6',
            'start_time' => 'nullable|date_format:H:i|required_with:end_time', 'end_time' => 'nullable|date_format:H:i|required_with:start_time',
            'date_from' => 'nullable|date', 'date_to' => 'nullable|date|after_or_equal:date_from',
            'multiplier' => 'required|numeric|min:1|max:5',
        ]);
        $d['days'] = array_values($d['days'] ?? []) ?: null;
        $d['instant_only'] = $request->boolean('instant_only');
        $d['is_active'] = $request->boolean('is_active');
        $surge?->exists ? $surge->update($d) : SurgeRule::create($d);
        return back()->with('success', 'Surge rule saved.');
    }

    public function toggleSurge(SurgeRule $surge)
    {
        $surge->update(['is_active' => ! $surge->is_active]);
        return back();
    }

    public function deleteSurge(SurgeRule $surge)
    {
        $surge->delete();
        return back()->with('success', 'Surge rule deleted.');
    }
}
