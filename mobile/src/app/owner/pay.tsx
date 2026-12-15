import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Alert, Linking, View } from 'react-native';
import { WebView } from 'react-native-webview';
import { Button, Screen, T } from '../../components/ui';
import { api, API_URL } from '../../lib/api';
import { C } from '../../lib/theme';

/** Cashfree web checkout inside a WebView. UPI app links are handed to Android. */
export default function Pay() {
  const { code } = useLocalSearchParams<{ code: string }>();
  const [session, setSession] = useState<{ payment_session_id: string; mode: string } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const done = useRef(false);

  const start = async () => {
    setError(null); setSession(null);
    try { setSession(await api(`/owner/bookings/${code}/pay`, { method: 'POST' })); } catch (e: any) { setError(e.message); }
  };
  useEffect(() => { start(); }, [code]);

  const finish = async () => {
    if (done.current) return;
    done.current = true;
    try {
      const r = await api(`/owner/bookings/${code}/verify-payment`, { method: 'POST' });
      if (r.booking.payment_status === 'paid') Alert.alert('Payment done 🎉', "We're finding your walker.");
      else Alert.alert('Payment not completed', 'You can try again from the booking.');
    } catch {}
    router.replace(`/owner/booking/${code}`);
  };

  if (error) return <Screen><T h={2}>Could not start payment</T><T muted>{error}</T><Button title="Try again" onPress={start} /><Button title="Pay later" kind="white" onPress={() => router.replace(`/owner/booking/${code}`)} /></Screen>;
  if (!session) return <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: C.sun }}><ActivityIndicator size="large" color={C.coral} /></View>;

  const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script></head>
  <body style="background:#ffd34d;font-family:sans-serif;display:grid;place-items:center;height:100vh;margin:0"><p>Opening secure payment…</p>
  <script>window.onload=function(){Cashfree({mode:${JSON.stringify(session.mode)}}).checkout({paymentSessionId:${JSON.stringify(session.payment_session_id)},redirectTarget:"_self"});};</script></body></html>`;

  return (
    <WebView
      source={{ html, baseUrl: API_URL }}
      originWhitelist={['*']}
      javaScriptEnabled
      domStorageEnabled
      setSupportMultipleWindows={false}
      onShouldStartLoadWithRequest={(req) => {
        const url = req.url;
        if (url.startsWith(API_URL) && url.includes('/paid')) { finish(); return false; }
        if (!/^https?:|^about:|^data:/.test(url)) { Linking.openURL(url).catch(() => Alert.alert('App not found', 'Install the UPI app or choose another method.')); return false; }
        return true;
      }}
      startInLoadingState
      renderLoading={() => <View style={{ position: 'absolute', inset: 0, alignItems: 'center', justifyContent: 'center', backgroundColor: C.sun }}><ActivityIndicator size="large" color={C.coral} /></View>}
    />
  );
}
