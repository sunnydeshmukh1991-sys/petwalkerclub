import { Fredoka_600SemiBold, Fredoka_700Bold } from '@expo-google-fonts/fredoka';
import { Nunito_400Regular, Nunito_700Bold, Nunito_800ExtraBold } from '@expo-google-fonts/nunito';
import { useFonts } from 'expo-font';
import { SplashScreen, Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useEffect, useRef } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from '../lib/auth';
import { listenForTaps } from '../lib/push';
import '../lib/walkTracking'; // registers the background GPS task at startup
import { C, F } from '../lib/theme';

SplashScreen.preventAutoHideAsync().catch(() => {});

function Root() {
  const { ready, user } = useAuth();
  const role = useRef<string | undefined>(undefined);
  role.current = user?.role;
  useEffect(() => listenForTaps(() => role.current), []);
  useEffect(() => { if (ready) SplashScreen.hideAsync().catch(() => {}); }, [ready]);
  if (!ready) return null;
  return (
    <Stack screenOptions={{
      headerStyle: { backgroundColor: C.sun }, headerShadowVisible: false, headerTintColor: C.ink,
      headerTitleStyle: { fontFamily: F.display, fontSize: 20 }, contentStyle: { backgroundColor: C.sun }, headerBackButtonDisplayMode: 'minimal',
    }}>
      <Stack.Screen name="index" options={{ headerShown: false }} />
      <Stack.Screen name="welcome" options={{ headerShown: false }} />
      <Stack.Screen name="login" options={{ title: '' }} />
      <Stack.Screen name="owner/(tabs)" options={{ headerShown: false }} />
      <Stack.Screen name="walker/(tabs)" options={{ headerShown: false }} />
      <Stack.Screen name="owner/booking/[code]" options={{ title: 'Booking' }} />
      <Stack.Screen name="owner/pet" options={{ title: 'Pet', presentation: 'modal' }} />
      <Stack.Screen name="owner/pay" options={{ title: 'Secure payment', presentation: 'modal' }} />
      <Stack.Screen name="walker/job/[code]" options={{ title: 'Walk' }} />
      <Stack.Screen name="notifications" options={{ title: 'Notifications' }} />
    </Stack>
  );
}

export default function Layout() {
  const [loaded] = useFonts({ Fredoka_600SemiBold, Fredoka_700Bold, Nunito_400Regular, Nunito_700Bold, Nunito_800ExtraBold });
  if (!loaded) return null;
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="dark" />
        <Root />
      </AuthProvider>
    </SafeAreaProvider>
  );
}
