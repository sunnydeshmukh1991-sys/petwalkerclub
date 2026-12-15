import { router } from 'expo-router';
import { Text, View } from 'react-native';
import { Button, Floaty, PopIn, Screen, T } from '../components/ui';
import { useAuth } from '../lib/auth';
import { C, F } from '../lib/theme';

export default function Welcome() {
  const { config } = useAuth();
  return (
    <Screen scroll={false} style={{ justifyContent: 'space-between', paddingTop: 30 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
        <View style={{ width: 40, height: 40, borderRadius: 20, backgroundColor: C.coral, alignItems: 'center', justifyContent: 'center' }}><Text style={{ fontSize: 20 }}>🐾</Text></View>
        <T style={{ fontFamily: F.display, fontSize: 22 }}>{config?.site_name || 'Pet Walker Club'}</T>
      </View>
      <View style={{ alignItems: 'center' }}>
        <Floaty><Text style={{ fontSize: 130 }}>🐕</Text></Floaty>
      </View>
      <View style={{ gap: 14 }}>
        <PopIn><T style={{ fontFamily: F.display, fontSize: 46, lineHeight: 48 }}>Walks that make tails go <Text style={{ color: C.coral }}>brrr.</Text></T></PopIn>
        <PopIn delay={120}><T style={{ fontSize: 17 }}>Book a verified walker by the hour. Right now ⚡ or later 📅.</T></PopIn>
        <PopIn delay={220}><Button title="I'm a pet parent" icon="🐶" onPress={() => router.push({ pathname: '/login', params: { role: 'owner' } })} /></PopIn>
        <PopIn delay={300}><Button title="I'm a walker" icon="🦮" kind="white" onPress={() => router.push({ pathname: '/login', params: { role: 'walker' } })} /></PopIn>
      </View>
    </Screen>
  );
}
