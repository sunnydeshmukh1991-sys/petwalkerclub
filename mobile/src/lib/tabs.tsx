import { Text } from 'react-native';
import { C, F } from './theme';

export const tabIcon = (e: string) => ({ focused }: { focused: boolean }) => <Text style={{ fontSize: focused ? 24 : 21, opacity: focused ? 1 : 0.75 }}>{e}</Text>;

export function tabOptions(bottom: number) {
  return {
    headerShown: false,
    tabBarActiveTintColor: C.sun,
    tabBarInactiveTintColor: C.ink,
    tabBarActiveBackgroundColor: C.ink,
    tabBarLabelStyle: { fontFamily: F.displayMed, fontSize: 11 },
    tabBarItemStyle: { borderRadius: 18, margin: 5 },
    tabBarStyle: { position: 'absolute' as const, left: 12, right: 12, bottom: Math.max(bottom, 10), marginHorizontal: 12, height: 70, borderRadius: 24, borderWidth: 3, borderTopWidth: 3, borderColor: C.ink, backgroundColor: C.white, paddingBottom: 0, elevation: 0 },
  };
}

