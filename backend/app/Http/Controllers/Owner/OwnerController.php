<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Pet;
use App\Models\PetType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OwnerController extends Controller
{
    public function home(Request $request)
    {
        $u = $request->user();
        return view('owner.home', [
            'pets' => $u->pets()->with('petType')->get(),
            'active' => $u->ownerBookings()->whereIn('status', ['searching', 'accepted', 'ongoing'])->with(['pet', 'walker', 'petType'])->orderBy('start_at')->get(),
            'recent' => $u->ownerBookings()->whereIn('status', ['completed', 'cancelled'])->with(['pet', 'walker'])->latest('start_at')->limit(5)->get(),
            'toRate' => $u->ownerBookings()->where('status', 'completed')->whereDoesntHave('ratings', fn ($q) => $q->where('from_user_id', $u->id))->count(),
        ]);
    }

    public function profile(Request $request)
    {
        return view('owner.profile', ['user' => $request->user()]);
    }

    public function saveProfile(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'nullable|email|max:120|unique:users,email,'.$u->id,
            'avatar' => 'nullable|image|max:4096',
        ]);
        if ($request->hasFile('avatar')) {
            if ($u->avatar) Storage::disk('public')->delete($u->avatar);
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }
        $u->update($data);
        return redirect()->route($u->pets()->exists() ? 'owner.home' : 'owner.pets.create')->with('success', 'Profile saved ✨');
    }

    public function pets(Request $request)
    {
        return view('owner.pets', ['pets' => $request->user()->pets()->with('petType')->get()]);
    }

    public function createPet()
    {
        return view('owner.pet-form', ['pet' => new Pet(), 'types' => PetType::active()->get()]);
    }

    public function editPet(Request $request, Pet $pet)
    {
        abort_unless($pet->owner_id === $request->user()->id, 404);
        return view('owner.pet-form', ['pet' => $pet, 'types' => PetType::active()->get()]);
    }

    public function savePet(Request $request, ?Pet $pet = null)
    {
        if ($pet?->exists) abort_unless($pet->owner_id === $request->user()->id, 404);
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'pet_type_id' => 'required|exists:pet_types,id',
            'breed' => 'nullable|string|max:60',
            'size' => 'required|in:small,medium,large',
            'age' => 'nullable|integer|min:0|max:40',
            'notes' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|max:4096',
            'vaccine_certificate' => ($pet?->hasVaccine() ? 'nullable|' : 'required|').Pet::VACCINE_RULE,
        ], [
            'vaccine_certificate.required' => 'Please upload your pet\'s vaccination certificate.',
            'vaccine_certificate.mimes' => 'Vaccination certificate must be a photo (JPG/PNG/WEBP) or a PDF.',
            'vaccine_certificate.max' => 'Vaccination certificate must be under 6 MB.',
        ]);
        unset($data['vaccine_certificate']);
        if ($request->hasFile('photo')) {
            if ($pet?->photo) Storage::disk('public')->delete($pet->photo);
            $data['photo'] = $request->file('photo')->store('pets', 'public');
        }
        if ($pet?->exists) {
            $pet->update($data);
        } else {
            $pet = $request->user()->pets()->create($data);
        }
        if ($request->hasFile('vaccine_certificate')) $pet->storeVaccine($request->file('vaccine_certificate'));
        return redirect()->route('owner.pets')->with('success', 'Pet saved 🐾');
    }

    public function deletePet(Request $request, Pet $pet)
    {
        abort_unless($pet->owner_id === $request->user()->id, 404);
        if ($pet->hasActiveBookings()) return back()->with('error', 'This pet has an active booking.');
        if (\App\Models\Booking::where('pet_id', $pet->id)->exists()) {
            return back()->with('error', 'Pets with past bookings are kept for your history.');
        }
        if ($pet->photo) Storage::disk('public')->delete($pet->photo);
        if ($pet->vaccine_certificate) Storage::disk('local')->delete($pet->vaccine_certificate);
        $pet->delete();
        return back()->with('success', 'Pet removed.');
    }

    public function vaccine(Request $request, Pet $pet)
    {
        abort_unless($pet->owner_id === $request->user()->id, 404);
        return self::sendVaccine($pet);
    }

    public static function sendVaccine(Pet $pet)
    {
        abort_unless($pet->vaccine_certificate && Storage::disk('local')->exists($pet->vaccine_certificate), 404);
        return response()->file(Storage::disk('local')->path($pet->vaccine_certificate), ['Cache-Control' => 'private, no-store']);
    }
}
