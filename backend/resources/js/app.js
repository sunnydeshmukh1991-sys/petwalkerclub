import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

window.Alpine = Alpine;
Alpine.plugin(collapse);

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

// JSON fetch helper with CSRF + friendly errors
window.api = async (url, { method = 'GET', body } = {}) => {
    const res = await fetch(url, {
        method,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        body: body ? JSON.stringify(body) : undefined,
        credentials: 'same-origin',
    });
    let data = {};
    try { data = await res.json(); } catch (_) {}
    if (res.status === 419) { location.reload(); throw new Error('Session expired, reloading…'); }
    if (!res.ok) {
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw new Error(first || data.message || 'Something went wrong. Try again.');
    }
    return data;
};

// Toasts
window.toast = (msg, type = 'ok') => window.dispatchEvent(new CustomEvent('toast', { detail: { msg, type } }));

// Confetti burst 🎉
window.confetti = (n = 60) => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const colors = ['#ff5a36', '#ffd34d', '#5bbf6a', '#7cc6ff', '#ff7b9c', '#b9a6ff'];
    for (let i = 0; i < n; i++) {
        const el = document.createElement('i');
        el.style.cssText = `position:fixed;z-index:9999;top:-20px;left:${Math.random() * 100}vw;width:${6 + Math.random() * 8}px;height:${10 + Math.random() * 10}px;background:${colors[i % colors.length]};border-radius:3px;pointer-events:none;animation:confetti ${1.6 + Math.random() * 1.6}s cubic-bezier(.2,.6,.4,1) forwards;animation-delay:${Math.random() * .3}s`;
        document.body.appendChild(el);
        setTimeout(() => el.remove(), 3600);
    }
};

// Theme toggle (persisted)
window.setTheme = (t) => { document.documentElement.dataset.theme = t; try { localStorage.setItem('pwc-theme', t); } catch (_) {} };

// Paw-print trail on click for any [data-paws] area
document.addEventListener('click', (e) => {
    const host = e.target.closest('[data-paws]');
    if (!host || e.target.closest('a,button,input,select,textarea,label')) return;
    const r = host.getBoundingClientRect();
    const el = document.createElement('div');
    el.innerHTML = '<svg viewBox="0 0 40 40" width="28" height="28"><g fill="#ff5a36"><ellipse cx="20" cy="26" rx="8" ry="7"/><circle cx="10" cy="16" r="4"/><circle cx="16" cy="9" r="4"/><circle cx="24" cy="9" r="4"/><circle cx="30" cy="16" r="4"/></g></svg>';
    el.style.cssText = `position:absolute;left:${e.clientX - r.left - 14}px;top:${e.clientY - r.top - 14}px;pointer-events:none;transform:rotate(${Math.random() * 60 - 30}deg);transition:opacity 1.4s;z-index:5`;
    if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
    host.appendChild(el);
    setTimeout(() => (el.style.opacity = 0), 300);
    setTimeout(() => el.remove(), 1700);
});

// Firebase web push (only if admin configured it)
window.initPush = async (cfg, vapid, swUrl) => {
    try {
        if (!cfg || !('Notification' in window) || !('serviceWorker' in navigator)) return;
        const [{ initializeApp }, { getMessaging, getToken, onMessage }] = await Promise.all([
            import('https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js'),
            import('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging.js'),
        ]);
        if (Notification.permission === 'default') await Notification.requestPermission();
        if (Notification.permission !== 'granted') return;
        const app = initializeApp(cfg);
        const reg = await navigator.serviceWorker.register(swUrl);
        const messaging = getMessaging(app);
        const token = await getToken(messaging, { vapidKey: vapid || undefined, serviceWorkerRegistration: reg });
        if (token && localStorage.getItem('pwc-fcm') !== token) {
            await window.api('/fcm-token', { method: 'POST', body: { token } });
            localStorage.setItem('pwc-fcm', token);
        }
        onMessage(messaging, (p) => window.toast((p.notification?.title || '') + ' ' + (p.notification?.body || ''), 'info'));
    } catch (e) { console.warn('push init skipped', e); }
};

// Load Google Maps once, with the key from admin settings
window.loadMaps = (key) => new Promise((resolve, reject) => {
    if (!key) return reject(new Error('no key'));
    if (window.google?.maps?.places) return resolve(window.google.maps);
    window.__mapsReady = () => resolve(window.google.maps);
    const s = document.createElement('script');
    s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&libraries=places&callback=__mapsReady&loading=async`;
    s.async = true; s.onerror = reject;
    document.head.appendChild(s);
});

/**
 * Walker GPS sharing: watches the position, buffers fixes and sends them in one
 * request every `every` seconds (cheap for shared hosting). Returns a stop function.
 */
window.shareLocation = (url, every = 5, onState = () => {}) => {
    if (!navigator.geolocation) { onState('unsupported'); return () => {}; }
    let buf = [], lock = null, sending = false;
    const flush = async () => {
        if (!buf.length || sending) return;
        const points = buf.splice(0, 200); sending = true;
        try { await api(url, { method: 'POST', body: { points } }); onState('ok'); }
        catch (e) { buf = points.concat(buf).slice(-500); onState('retry'); }
        sending = false;
    };
    const id = navigator.geolocation.watchPosition(
        (p) => buf.push({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy || 0), at: p.timestamp || Date.now() }),
        (e) => onState(e.code === 1 ? 'denied' : 'error'),
        { enableHighAccuracy: true, maximumAge: 3000, timeout: 20000 },
    );
    const t = setInterval(flush, every * 1000);
    const wake = async () => { try { lock = await navigator.wakeLock?.request('screen'); } catch (e) {} };
    wake();
    const vis = () => { if (!document.hidden) { wake(); flush(); } };
    document.addEventListener('visibilitychange', vis);
    return () => { navigator.geolocation.clearWatch(id); clearInterval(t); flush(); lock?.release?.(); document.removeEventListener('visibilitychange', vis); };
};

Alpine.start();
