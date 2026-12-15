@php($fbCfg = json_decode((string) \App\Services\Settings::get('firebase_web_config'), true))
@if(is_array($fbCfg) && auth()->check())
<script type="module">
    window.addEventListener('load', () => setTimeout(() => window.initPush(@json($fbCfg), @json(\App\Services\Settings::get('firebase_vapid_key')), @json(route('firebase.sw'))), 1500));
</script>
@endif
