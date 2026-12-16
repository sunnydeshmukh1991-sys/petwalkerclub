import * as Location from 'expo-location';
import * as TaskManager from 'expo-task-manager';
import { api, loadToken } from './api';

/**
 * Background GPS for an ongoing walk. Runs as an Android foreground service
 * (shows a "Sharing live location" notification), so tracking keeps going when
 * the screen is off or the walker switches apps.
 */
export const WALK_TASK = 'pwc-walk-tracking';

let tokenLoaded = false;

TaskManager.defineTask(WALK_TASK, async ({ data, error }: any) => {
  if (error || !data?.locations?.length) return;
  if (!tokenLoaded) { await loadToken(); tokenLoaded = true; }
  const points = (data.locations as Location.LocationObject[]).map((l) => ({
    lat: l.coords.latitude, lng: l.coords.longitude, accuracy: Math.round(l.coords.accuracy ?? 0), at: l.timestamp,
  }));
  try {
    const r = await api<{ tracking?: boolean }>('/walker/location', { method: 'POST', body: { points } });
    if (r.tracking === false) await stopWalkTracking(); // walk finished or cancelled elsewhere
  } catch (e: any) {
    if (e?.status === 401) await stopWalkTracking();
  }
});

/** Returns 'background' when screen-off tracking is on, 'foreground' when only in-app, or 'denied'. */
export async function startWalkTracking(): Promise<'background' | 'foreground' | 'denied'> {
  const fg = await Location.requestForegroundPermissionsAsync();
  if (fg.status !== 'granted') return 'denied';
  let bg = false;
  try { bg = (await Location.requestBackgroundPermissionsAsync()).status === 'granted'; } catch {}
  if (!bg) return 'foreground';
  if (await Location.hasStartedLocationUpdatesAsync(WALK_TASK).catch(() => false)) return 'background';
  await Location.startLocationUpdatesAsync(WALK_TASK, {
    accuracy: Location.Accuracy.High,
    timeInterval: 5000,
    distanceInterval: 5,
    deferredUpdatesInterval: 5000,
    pausesUpdatesAutomatically: false,
    activityType: Location.ActivityType.Fitness,
    showsBackgroundLocationIndicator: true,
    foregroundService: {
      notificationTitle: 'Walk in progress 🦮',
      notificationBody: 'Sharing live location with the pet parent',
      notificationColor: '#ff5a36',
      killServiceOnDestroy: false,
    },
  });
  return 'background';
}

export async function stopWalkTracking() {
  try {
    if (await Location.hasStartedLocationUpdatesAsync(WALK_TASK)) await Location.stopLocationUpdatesAsync(WALK_TASK);
  } catch {}
}
