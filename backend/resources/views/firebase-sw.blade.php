@php($cfg = json_decode((string) \App\Services\Settings::get('firebase_web_config'), true))
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');
@if(is_array($cfg))
firebase.initializeApp({!! json_encode($cfg) !!});
const messaging = firebase.messaging();
@endif
self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = e.notification?.data?.FCM_MSG?.data?.url || e.notification?.data?.url || '/';
    e.waitUntil(clients.openWindow(url));
});
