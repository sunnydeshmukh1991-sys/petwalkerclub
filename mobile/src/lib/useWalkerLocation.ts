import * as Location from 'expo-location';
import { useEffect } from 'react';
import { api } from './api';

/** Sends the walker's location to the server while `active` is true (foreground only). */
export function useWalkerLocation(active: boolean) {
  useEffect(() => {
    if (!active) return;
    let sub: Location.LocationSubscription | null = null;
    let cancelled = false;
    (async () => {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted' || cancelled) return;
      sub = await Location.watchPositionAsync({ accuracy: Location.Accuracy.High, timeInterval: 20000, distanceInterval: 25 }, (p) => {
        api('/walker/location', { method: 'POST', body: { lat: p.coords.latitude, lng: p.coords.longitude } }).catch(() => {});
      });
      if (cancelled) sub.remove();
    })();
    return () => { cancelled = true; sub?.remove(); };
  }, [active]);
}
