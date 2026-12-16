<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\Cashfree;
use App\Services\Fcm;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class SettingsController extends Controller
{
    public function edit(string $group = 'general')
    {
        abort_unless(isset(Settings::GROUPS[$group]), 404);
        $values = [];
        foreach (Settings::GROUPS[$group]['fields'] as $k => $f) {
            $v = Settings::get($k);
            $values[$k] = ! empty($f['secret']) ? ($v ? '••••••••'.substr($v, -4) : '') : $v;
        }
        return view('admin.settings', ['group' => $group, 'def' => Settings::GROUPS[$group], 'values' => $values, 'groups' => Settings::GROUPS]);
    }

    public function update(Request $request, string $group)
    {
        abort_unless(isset(Settings::GROUPS[$group]), 404);
        foreach (Settings::GROUPS[$group]['fields'] as $k => $f) {
            $v = $request->input($k);
            $secret = ! empty($f['secret']);
            if ($secret && ($v === null || str_starts_with((string) $v, '••••'))) continue; // unchanged
            if ($request->boolean('clear_'.$k)) $v = null;
            if (($f['type'] ?? '') === 'number' && $v !== null && ! is_numeric($v)) return back()->with('error', $f['label'].' must be a number.');
            if ($k === 'firebase_service_account' && $v) {
                $j = json_decode($v, true);
                if (! isset($j['client_email'], $j['private_key'])) return back()->with('error', 'Service account JSON is not valid.');
            }
            if ($k === 'firebase_web_config' && $v && ! is_array(json_decode($v, true))) {
                return back()->with('error', 'Firebase web config must be valid JSON.');
            }
            Setting::put($k, is_string($v) ? trim($v) : $v, $secret);
        }
        return back()->with('success', Settings::GROUPS[$group]['title'].' saved ✅');
    }

    public function test(string $group)
    {
        try {
            $msg = match ($group) {
                'cashfree' => $this->testCashfree(),
                'firebase' => Fcm::configured() ? (Fcm::send(auth()->user()->fcm_token, 'Test push ✅', 'Firebase is working!') ? 'Push sent to your browser.' : 'Credentials look valid, but this browser has no push token yet (allow notifications first).') : 'Service account not set.',
                'maps' => Settings::get('google_maps_key') ? 'Key saved. Open a booking page to see the map load.' : 'No key set.',
                'msg91' => Settings::get('msg91_auth_key') ? $this->testMsg91() : 'No auth key set.',
                default => 'Nothing to test.',
            };
        } catch (\Throwable $e) {
            $msg = 'Error: '.$e->getMessage();
        }
        return back()->with('info', $msg);
    }

    protected function testCashfree(): string
    {
        if (! Cashfree::configured()) return 'App ID / secret not set.';
        $base = Cashfree::mode() === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg';
        $r = Http::timeout(15)->withHeaders([
            'x-client-id' => Settings::get('cashfree_app_id'), 'x-client-secret' => Settings::get('cashfree_secret_key'),
            'x-api-version' => Settings::get('cashfree_api_version', '2025-01-01'),
        ])->get($base.'/orders/pwc_connection_test_'.time());
        return in_array($r->status(), [401, 403], true) ? 'Cashfree rejected the keys ('.$r->status().'). Check mode and keys.' : 'Cashfree keys accepted ('.Cashfree::mode().').';
    }

    protected function testMsg91(): string
    {
        $r = Http::timeout(15)->withHeaders(['authkey' => Settings::get('msg91_auth_key')])->get('https://control.msg91.com/api/balance.php', ['authkey' => Settings::get('msg91_auth_key'), 'type' => '4']);
        return 'MSG91 replied: '.str($r->body())->limit(120);
    }

    public function account()
    {
        return view('admin.account', ['admins' => User::where('role', 'admin')->get()]);
    }

    public function saveAccount(Request $request)
    {
        $u = $request->user();
        $d = $request->validate(['name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email,'.$u->id, 'current_password' => 'required_with:password', 'password' => 'nullable|min:8|confirmed']);
        if (! empty($d['password'])) {
            if (! Hash::check($d['current_password'], $u->password)) return back()->with('error', 'Current password is wrong.');
            $u->password = $d['password'];
        }
        $u->fill(['name' => $d['name'], 'email' => $d['email']])->save();
        return back()->with('success', 'Account updated.');
    }

    public function addAdmin(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email', 'password' => 'required|min:8']);
        User::create($d + ['role' => 'admin']);
        return back()->with('success', 'Admin added.');
    }

    /** Migrations not yet applied (after uploading a newer version of the site). */
    public static function pendingMigrations(): array
    {
        try {
            $m = app('migrator');
            if (! $m->repositoryExists()) return [];
            $files = array_keys($m->getMigrationFiles(database_path('migrations')));
            return array_values(array_diff($files, $m->getRepository()->getRan()));
        } catch (\Throwable) {
            return [];
        }
    }

    public function system()
    {
        $error = null;
        try {
            $m = app('migrator');
            $files = array_keys($m->getMigrationFiles(database_path('migrations')));
            $ran = $m->repositoryExists() ? $m->getRepository()->getRan() : [];
            $pending = array_values(array_diff($files, $ran));
        } catch (\Throwable $e) {
            $files = $pending = [];
            $error = $e->getMessage();
        }
        $checks = [
            ['PHP version '.PHP_VERSION, version_compare(PHP_VERSION, '8.3.0', '>=')],
            ['Style files (public/build)', is_file(public_path('build/manifest.json'))],
            ['storage/ is writable', is_writable(storage_path('app')) && is_writable(storage_path('framework/views'))],
            ['Debug mode off (APP_DEBUG=false)', ! config('app.debug')],
            ['Cron running (last run '.(($t = \Illuminate\Support\Facades\Cache::get('pwc_cron_at')) ? \Illuminate\Support\Carbon::parse($t)->diffForHumans() : 'never').')', $t && \Illuminate\Support\Carbon::parse($t)->gt(now()->subMinutes(10))],
        ];
        return view('admin.system', ['cronUrl' => \App\Http\Controllers\CronController::url(), 'cronOk' => $checks[4][1], 'pending' => $pending, 'total' => count($files), 'error' => $error, 'checks' => $checks]);
    }

    public function newCronToken()
    {
        \App\Models\Setting::put('cron_token', \Illuminate\Support\Str::random(40));
        return back()->with('success', 'New cron link created. Update it in your pinger.');
    }

    public function runUpdates()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $out = trim(\Illuminate\Support\Facades\Artisan::output());
        } catch (\Throwable $e) {
            return back()->with('error', 'Update failed: '.$e->getMessage());
        }
        try { \Illuminate\Support\Facades\Artisan::call('view:clear'); \Illuminate\Support\Facades\Artisan::call('config:clear'); \Illuminate\Support\Facades\Artisan::call('route:clear'); } catch (\Throwable) {}
        return back()->with('success', 'Database updated ✅')->with('migrate_output', $out);
    }
}
