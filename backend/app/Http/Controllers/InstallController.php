<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time web installer for shared hosting without SSH:
 * runs migrations, seeds base data and creates the first admin.
 * Locks itself as soon as an admin exists.
 */
class InstallController extends Controller
{
    protected function installed(): bool
    {
        try {
            return Schema::hasTable('users') && User::where('role', 'admin')->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function show()
    {
        if ($this->installed()) return redirect()->route('admin.login');
        $dbOk = true; $dbError = null;
        try { DB::connection()->getPdo(); } catch (\Throwable $e) { $dbOk = false; $dbError = $e->getMessage(); }
        return view('install', compact('dbOk', 'dbError'));
    }

    public function run(Request $request)
    {
        if ($this->installed()) return redirect()->route('admin.login');
        $d = $request->validate(['name' => 'required|string|max:80', 'email' => 'required|email', 'password' => 'required|min:8|confirmed']);
        @set_time_limit(300);
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);
        try { Artisan::call('storage:link'); } catch (\Throwable) {}
        $admin = User::create($d + ['role' => 'admin']);
        Auth::login($admin);
        return redirect()->route('admin.settings', 'general')->with('success', 'Installed! 🎉 Now add your keys in Settings.');
    }
}
