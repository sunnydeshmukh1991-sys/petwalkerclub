import * as Location from 'expo-location';
import { useEffect, useRef } from 'react';
import { api } from './api';

/**
 * Sends the walker's location while `active` is true and the app is open.
 * Fixes are buffered and sent together every `every` seconds.
 */
export function useWalkerLocation(active: boolean, every = 20) {
  const buf = useRef<any[]>([]);
  useEffect(() => {
    if (!active) return;
    let sub: Location.LocationSubscription | null = null;
    let cancelled = false;
    const flush = () => {
      if (!buf.current.length) return;
      const points = buf.current.splice(0, 200);
      api('/walker/location', { method: 'POST', body: { points } }).catch(() => { buf.current = points.concat(buf.current).slice(-500); });
    };
    const t = setInterval(flush, every * 1000);
    (async () => {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted' || cancelled) return;
      sub = await Location.watchPositionAsync({ accuracy: Location.Accuracy.High, timeInterval: Math.min(every, 10) * 1000, distanceInterval: 5 }, (p) => {
        buf.current.push({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy ?? 0), at: p.timestamp });
      });
      if (cancelled) sub.remove();
    })();
    return () => { cancelled = true; clearInterval(t); flush(); sub?.remove(); };
  }, [active, every]);
}
