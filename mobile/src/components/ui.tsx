import * as Haptics from 'expo-haptics';
import React, { useEffect, useRef } from 'react';
import {
  ActivityIndicator, Animated, Image, Pressable, RefreshControl, ScrollView, StyleProp, StyleSheet, Text, TextInput, TextInputProps, TextStyle, View, ViewStyle,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { C, F, statusColors } from '../lib/theme';

export const T = ({ style, h, muted, bold, children, ...p }: { style?: StyleProp<TextStyle>; h?: 1 | 2 | 3; muted?: boolean; bold?: boolean; children: React.ReactNode; numberOfLines?: number }) => (
  <Text
    {...p}
    style={[
      { fontFamily: F.body, fontSize: 15, color: C.ink },
      h === 1 && { fontFamily: F.display, fontSize: 32, lineHeight: 36 },
      h === 2 && { fontFamily: F.display, fontSize: 22 },
      h === 3 && { fontFamily: F.displayMed, fontSize: 17 },
      bold && { fontFamily: F.bodyHeavy },
      muted && { color: C.muted },
      style,
    ]}
  >
    {children}
  </Text>
);

export function Screen({ children, scroll = true, refreshing, onRefresh, style, bg = C.sun, edges }: { children: React.ReactNode; scroll?: boolean; refreshing?: boolean; onRefresh?: () => void; style?: StyleProp<ViewStyle>; bg?: string; edges?: ('top' | 'bottom')[] }) {
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: bg }} edges={edges ?? ['top']}>
      {scroll ? (
        <ScrollView contentContainerStyle={[{ padding: 18, paddingBottom: 120, gap: 14 }, style]} keyboardShouldPersistTaps="handled"
          refreshControl={onRefresh ? <RefreshControl refreshing={!!refreshing} onRefresh={onRefresh} tintColor={C.ink} colors={[C.coral]} /> : undefined}>
          {children}
        </ScrollView>
      ) : (
        <View style={[{ flex: 1, padding: 18 }, style]}>{children}</View>
      )}
    </SafeAreaView>
  );
}

export function Card({ children, style, flat, color, onPress }: { children: React.ReactNode; style?: StyleProp<ViewStyle>; flat?: boolean; color?: string; onPress?: () => void }) {
  const body = (pressed = false) => (
    <View style={[{ marginRight: flat ? 0 : 5, marginBottom: flat ? 0 : 5 }]}>
      {!flat && <View style={[s.shadow, { borderRadius: 22 }]} />}
      <View style={[s.card, { backgroundColor: color ?? C.white }, pressed && { transform: [{ translateX: 3 }, { translateY: 3 }] }, style]}>{children}</View>
    </View>
  );
  if (!onPress) return body();
  return <Pressable onPress={() => { Haptics.selectionAsync(); onPress(); }}>{({ pressed }) => body(pressed)}</Pressable>;
}

type BtnProps = { title: string; onPress?: () => void; kind?: 'coral' | 'ink' | 'white' | 'mint' | 'sun'; loading?: boolean; disabled?: boolean; small?: boolean; style?: StyleProp<ViewStyle>; icon?: string };
export function Button({ title, onPress, kind = 'coral', loading, disabled, small, style, icon }: BtnProps) {
  const bg = { coral: C.coral, ink: C.ink, white: C.white, mint: C.mint, sun: C.sun }[kind];
  const fg = kind === 'white' || kind === 'sun' ? C.ink : kind === 'ink' ? C.sun : C.white;
  const off = disabled || loading;
  return (
    <Pressable disabled={off} onPress={() => { Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light); onPress?.(); }} style={[{ opacity: off ? 0.55 : 1 }, style]}>
      {({ pressed }) => (
        <View style={{ marginRight: 4, marginBottom: 4 }}>
          <View style={[s.shadow, { borderRadius: 99, top: pressed ? 2 : 4, left: pressed ? 2 : 4 }]} />
          <View style={[s.btn, small && s.btnSm, { backgroundColor: bg }, pressed && { transform: [{ translateX: 2 }, { translateY: 2 }] }]}>
            {loading ? <ActivityIndicator color={fg} /> : <Text style={{ fontFamily: F.display, fontSize: small ? 14 : 17, color: fg }}>{icon ? icon + '  ' : ''}{title}</Text>}
          </View>
        </View>
      )}
    </Pressable>
  );
}

export function Input({ label, style, ...p }: TextInputProps & { label?: string }) {
  return (
    <View style={{ gap: 6 }}>
      {label ? <T style={{ fontFamily: F.displayMed, fontSize: 14 }}>{label}</T> : null}
      <TextInput placeholderTextColor="#8a85a3" {...p} style={[s.input, p.multiline && { minHeight: 96, textAlignVertical: 'top', paddingTop: 12 }, style]} />
    </View>
  );
}

export function Chip({ label, on, onPress }: { label: string; on?: boolean; onPress?: () => void }) {
  return (
    <Pressable onPress={() => { Haptics.selectionAsync(); onPress?.(); }} style={[s.chip, on && { backgroundColor: C.ink }]}>
      <Text style={{ fontFamily: F.displayMed, fontSize: 14, color: on ? C.sun : C.ink }}>{label}</Text>
    </Pressable>
  );
}

export function Pill({ status, label, color, text }: { status?: string; label: string; color?: string; text?: string }) {
  const [bg, fg] = status ? statusColors[status] ?? [C.white, C.ink] : [color ?? C.white, text ?? C.ink];
  return (
    <View style={[s.pill, { backgroundColor: bg }]}><Text style={{ fontFamily: F.displayMed, fontSize: 12, color: fg }}>{label}</Text></View>
  );
}

export function Avatar({ uri, text, size = 48, bg = C.pink }: { uri?: string | null; text?: string; size?: number; bg?: string }) {
  return (
    <View style={[s.avatar, { width: size, height: size, backgroundColor: bg }]}>
      {uri ? <Image source={{ uri }} style={{ width: '100%', height: '100%' }} /> : <Text style={{ fontFamily: F.display, fontSize: size / 2.4, color: C.ink }}>{text ?? '🐾'}</Text>}
    </View>
  );
}

export const Stars = ({ value, count }: { value: number; count?: number }) => (
  <T style={{ fontFamily: F.displayMed, fontSize: 14 }}><Text style={{ color: C.coral }}>★ </Text>{value > 0 ? value.toFixed(1) : 'New'}{count ? <Text style={{ color: C.muted }}> ({count})</Text> : null}</T>
);

export function Floaty({ children, style }: { children: React.ReactNode; style?: StyleProp<ViewStyle> }) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(Animated.sequence([
      Animated.timing(v, { toValue: 1, duration: 1800, useNativeDriver: true }),
      Animated.timing(v, { toValue: 0, duration: 1800, useNativeDriver: true }),
    ]));
    loop.start();
    return () => loop.stop();
  }, []);
  return <Animated.View style={[style, { transform: [{ translateY: v.interpolate({ inputRange: [0, 1], outputRange: [0, -10] }) }, { rotate: v.interpolate({ inputRange: [0, 1], outputRange: ['0deg', '4deg'] }) }] }]}>{children}</Animated.View>;
}

export function PopIn({ children, delay = 0, style }: { children: React.ReactNode; delay?: number; style?: StyleProp<ViewStyle> }) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => { Animated.spring(v, { toValue: 1, delay, friction: 5, tension: 80, useNativeDriver: true }).start(); }, []);
  return <Animated.View style={[style, { opacity: v, transform: [{ translateY: v.interpolate({ inputRange: [0, 1], outputRange: [24, 0] }) }, { scale: v.interpolate({ inputRange: [0, 1], outputRange: [0.85, 1] }) }] }]}>{children}</Animated.View>;
}

export function Empty({ emoji, title, text, children }: { emoji: string; title: string; text?: string; children?: React.ReactNode }) {
  return (
    <Card flat style={{ alignItems: 'center', padding: 28, gap: 6 }}>
      <Floaty><Text style={{ fontSize: 54 }}>{emoji}</Text></Floaty>
      <T h={2} style={{ textAlign: 'center' }}>{title}</T>
      {text ? <T muted style={{ textAlign: 'center' }}>{text}</T> : null}
      {children ? <View style={{ marginTop: 10 }}>{children}</View> : null}
    </Card>
  );
}

export const Row = ({ children, style }: { children: React.ReactNode; style?: StyleProp<ViewStyle> }) => <View style={[{ flexDirection: 'row', alignItems: 'center', gap: 10 }, style]}>{children}</View>;

export const Loading = () => <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: C.sun }}><ActivityIndicator size="large" color={C.coral} /></View>;

export const s = StyleSheet.create({
  card: { borderWidth: 3, borderColor: C.ink, borderRadius: 22, padding: 16 },
  shadow: { position: 'absolute', top: 5, left: 5, right: -5, bottom: -5, backgroundColor: C.ink },
  btn: { borderWidth: 3, borderColor: C.ink, borderRadius: 99, minHeight: 50, paddingHorizontal: 22, alignItems: 'center', justifyContent: 'center', flexDirection: 'row' },
  btnSm: { minHeight: 38, paddingHorizontal: 14, borderWidth: 2.5 },
  input: { borderWidth: 3, borderColor: C.ink, borderRadius: 16, backgroundColor: C.white, paddingHorizontal: 14, minHeight: 50, fontFamily: F.body, fontSize: 16, color: C.ink },
  chip: { borderWidth: 2.5, borderColor: C.ink, borderRadius: 99, paddingHorizontal: 14, paddingVertical: 7, backgroundColor: C.white },
  pill: { borderWidth: 2, borderColor: C.ink, borderRadius: 99, paddingHorizontal: 9, paddingVertical: 2, alignSelf: 'flex-start' },
  avatar: { borderWidth: 3, borderColor: C.ink, borderRadius: 999, overflow: 'hidden', alignItems: 'center', justifyContent: 'center' },
});
