<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalkerProfile;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class OtpLoginController extends Controller
{
    public function show(Request $request, string $role = 'owner')
    {
        return view('auth.login', ['role' => $role, 'testMode' => OtpService::testMode()]);
    }

    public function walker(Request $request)
    {
        return $this->show($request, 'walker');
    }

    public function send(Request $request)
    {
        $request->validate(['phone' => 'required|string|max:20', 'role' => 'required|in:owner,walker']);
        $phone = OtpService::normalizePhone($request->phone);
        if (! OtpService::validPhone($phone)) return response()->json(['message' => 'Enter a valid 10-digit mobile number.'], 422);

        $existing = User::where('phone', $phone)->first();
        if ($existing && $existing->role !== $request->role) {
            $other = $existing->role === 'walker' ? 'walker' : ($existing->role === 'admin' ? 'admin' : 'pet parent');
            return response()->json(['message' => "This number is registered as a $other. Use the $other login."], 422);
        }
        if ($existing?->isBanned()) return response()->json(['message' => 'This account is suspended. Contact support.'], 403);

        try {
            OtpService::send($phone);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 429);
        }
        return response()->json(['ok' => true, 'is_new' => ! $existing, 'test_mode' => OtpService::testMode()]);
    }

    public function verify(Request $request)
    {
        $request->validate(['phone' => 'required', 'otp' => 'required|digits:6', 'role' => 'required|in:owner,walker', 'name' => 'nullable|string|max:80']);
        $phone = OtpService::normalizePhone($request->phone);
        if (! OtpService::verify($phone, $request->otp)) return response()->json(['message' => 'Wrong or expired OTP.'], 422);

        $user = self::findOrCreate($phone, $request->role, $request->name);
        if ($user->role !== $request->role || $user->isBanned()) return response()->json(['message' => 'This account cannot sign in here.'], 403);

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        $to = $user->isWalker()
            ? ($user->walkerProfile->kyc_status === 'approved' ? route('walker.home') : route('walker.kyc'))
            : ($user->name ? route('owner.home') : route('owner.profile'));
        return response()->json(['ok' => true, 'redirect' => redirect()->intended($to)->getTargetUrl()]);
    }

    public static function findOrCreate(string $phone, string $role, ?string $name): User
    {
        $user = User::firstOrCreate(['phone' => $phone], ['role' => $role, 'name' => $name ?: null]);
        if (! $user->name && $name) $user->update(['name' => $name]);
        if ($user->isWalker() && ! $user->walkerProfile) WalkerProfile::create(['user_id' => $user->id]);
        return $user->load('walkerProfile');
    }

    public function logout(Request $request)
    {
        $role = $request->user()?->role;
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect($role === 'admin' ? route('admin.login') : ($role === 'walker' ? route('walker.login') : '/'));
    }
}
