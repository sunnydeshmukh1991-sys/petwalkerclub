import { Tabs } from 'expo-router/js-tabs';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { tabIcon, tabOptions } from '../../../lib/tabs';

export default function OwnerTabs() {
  const { bottom } = useSafeAreaInsets();
  return (
    <Tabs screenOptions={tabOptions(bottom)}>
      <Tabs.Screen name="index" options={{ title: 'Home', tabBarIcon: tabIcon('🏠') }} />
      <Tabs.Screen name="book" options={{ title: 'Book', tabBarIcon: tabIcon('🦮') }} />
      <Tabs.Screen name="bookings" options={{ title: 'Bookings', tabBarIcon: tabIcon('📅') }} />
      <Tabs.Screen name="pets" options={{ title: 'Pets', tabBarIcon: tabIcon('🐶') }} />
      <Tabs.Screen name="profile" options={{ title: 'Profile', tabBarIcon: tabIcon('🙂') }} />
    </Tabs>
  );
}
