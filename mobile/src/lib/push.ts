import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { router } from 'expo-router';
import { Platform } from 'react-native';
import { api } from './api';

Notifications.setNotificationHandler({
  handleNotification: async () => ({ shouldShowBanner: true, shouldShowList: true, shouldPlaySound: true, shouldSetBadge: false }),
});

let registered = false;

/** Gets the native FCM token and sends it to our backend (Firebase keys live in the admin panel). */
export async function registerPush() {
  if (registered || !Device.isDevice) return;
  try {
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('bookings', {
        name: 'Bookings', importance: Notifications.AndroidImportance.MAX, vibrationPattern: [0, 250, 250, 250], lightColor: '#ff5a36',
      });
    }
    let { status } = await Notifications.getPermissionsAsync();
    if (status !== 'granted') status = (await Notifications.requestPermissionsAsync()).status;
    if (status !== 'granted') return;
    const t = await Notifications.getDevicePushTokenAsync();
    await api('/fcm-token', { method: 'POST', body: { token: String(t.data) } });
    registered = true;
  } catch (e) {
    console.warn('push registration skipped', e);
  }
}

/** Tapping a notification opens the related screen. */
export function listenForTaps(role: () => string | undefined) {
  const sub = Notifications.addNotificationResponseReceivedListener((resp) => {
    const code = (resp.notification.request.content.data as any)?.booking;
    const r = role();
    if (!code || !r) return;
    router.push(r === 'walker' ? `/walker/job/${code}` : `/owner/booking/${code}`);
  });
  return () => sub.remove();
}
