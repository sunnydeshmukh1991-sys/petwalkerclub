import { Tabs } from 'expo-router/js-tabs';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useAuth } from '../../../lib/auth';
import { tabIcon, tabOptions } from '../../../lib/tabs';

export default function WalkerTabs() {
  const { bottom } = useSafeAreaInsets();
  const { kyc } = useAuth();
  const ok = kyc === 'approved';
  const base = tabOptions(bottom);
  return (
    <Tabs screenOptions={{ ...base, tabBarStyle: ok ? base.tabBarStyle : { display: 'none' } }}>
      <Tabs.Screen name="index" options={{ title: 'Home', tabBarIcon: tabIcon('🏠') }} />
      <Tabs.Screen name="requests" options={{ title: 'Requests', tabBarIcon: tabIcon('⚡') }} />
      <Tabs.Screen name="jobs" options={{ title: 'My walks', tabBarIcon: tabIcon('📋') }} />
      <Tabs.Screen name="earnings" options={{ title: 'Earnings', tabBarIcon: tabIcon('💰') }} />
      <Tabs.Screen name="profile" options={{ title: 'Profile', tabBarIcon: tabIcon('🙂') }} />
    </Tabs>
  );
}
