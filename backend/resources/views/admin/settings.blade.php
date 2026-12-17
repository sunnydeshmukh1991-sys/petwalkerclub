<x-layouts.admin title="Settings & keys">
    <div class="flex gap-2 overflow-x-auto pb-2 mb-5">
        @foreach($groups as $k => $g)<a href="{{ route('admin.settings', $k) }}" class="btn btn-sm {{ $k === $group ? 'btn-ink' : 'btn-white' }}">{{ $g['title'] }}</a>@endforeach
    </div>
    <div class="grid xl:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">
        <form method="POST" action="{{ route('admin.settings.update', $group) }}" class="card p-6 space-y-4">
            @csrf
            <h2 class="text-2xl font-bold">{{ $def['title'] }}</h2>
            @foreach($def['fields'] as $k => $f)
                @php($type = $f['type'] ?? 'text')
                <div>
                    <label class="label" for="{{ $k }}">{{ $f['label'] }} @if(!empty($f['secret']))<span class="pill pill-incomplete ml-1">🔒 encrypted</span>@endif</label>
                    @if($type === 'select')
                        <select id="{{ $k }}" name="{{ $k }}" class="input">@foreach($f['options'] as $ov => $ol)<option value="{{ $ov }}" @selected((string) $values[$k] === (string) $ov)>{{ $ol }}</option>@endforeach</select>
                    @elseif($type === 'textarea')
                        <textarea id="{{ $k }}" name="{{ $k }}" class="input font-mono text-xs !min-h-32" spellcheck="false" placeholder="{{ !empty($f['secret']) && $values[$k] ? 'Saved ('.$values[$k].'). Paste new JSON to replace.' : '' }}">{{ empty($f['secret']) ? $values[$k] : '' }}</textarea>
                    @else
                        <input id="{{ $k }}" name="{{ $k }}" type="{{ $type === 'number' ? 'number' : 'text' }}" step="any" class="input {{ !empty($f['secret']) ? 'font-mono' : '' }}" value="{{ $values[$k] }}" autocomplete="off" spellcheck="false">
                    @endif
                    @if(!empty($f['secret']) && $values[$k])<label class="text-xs flex items-center gap-1 mt-1 muted"><input type="checkbox" name="clear_{{ $k }}" value="1"> Remove saved value</label>@endif
                </div>
            @endforeach
            <button class="btn">Save {{ strtolower($def['title']) }}</button>
        </form>
        <aside class="space-y-4">
            @if(in_array($group, ['cashfree', 'msg91', 'firebase', 'maps']))
                <form method="POST" action="{{ route('admin.settings.test', $group) }}" class="card p-5">@csrf<h3 class="font-bold text-lg">Test connection</h3><p class="muted text-sm mb-3">Save first, then test.</p><button class="btn btn-white btn-sm w-full">🔌 Run test</button></form>
            @endif
            <div class="card-flat p-5 text-sm space-y-2">
                <h3 class="font-bold text-lg">Where to find these</h3>
                @switch($group)
                    @case('cashfree')
                        <p>Cashfree dashboard → Developers → API Keys. Use <b>Sandbox</b> keys for testing.</p>
                        <p>Webhook URL (Developers → Webhooks):<br><code class="break-all text-xs">{{ route('cashfree.webhook') }}</code></p>
                        <p>Cashfree also asks for Terms, Privacy, Refund and Contact pages. They're already live on your site footer.</p>
                        @break
                    @case('msg91')
                        <p>MSG91 → API → Auth key. Create an OTP template (with DLT approval) and paste its template ID. Use the variable <code>##OTP##</code> in the template.</p>
                        @break
                    @case('maps')
                        <p>Google Cloud Console → APIs → enable <b>Maps JavaScript API</b> and <b>Places API</b>. Create an API key and restrict it to your domain.</p>
                        @break
                    @case('firebase')
                        <p><b>Service account:</b> Firebase console → Project settings → Service accounts → Generate new private key. Paste the whole JSON.</p>
                        <p><b>Web config:</b> Project settings → General → Your apps → Web app → config object (as JSON).</p>
                        <p><b>VAPID key:</b> Project settings → Cloud Messaging → Web Push certificates.</p>
                        <p>The Android app needs its own <code>google-services.json</code>, which is added at build time.</p>
                        @break
                    @default
                        <p>These values apply instantly across the website and app.</p>
                @endswitch
            </div>
        </aside>
    </div>
</x-layouts.admin>
