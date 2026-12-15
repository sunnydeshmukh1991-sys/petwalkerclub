import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { Alert, Text, View } from 'react-native';
import { Avatar, Button, Card, Empty, Pill, PopIn, Row, Screen, T } from '../../../components/ui';
import { api, Booking, money } from '../../../lib/api';
import { C, F } from '../../../lib/theme';

export default function Requests() {
  const [items, setItems] = useState<Booking[] | null>(null);
  const [busy, setBusy] = useState(false);
  const [acting, setActing] = useState<string | null>(null);
  const load = async () => { setBusy(true); try { setItems((await api<{ data: Booking[] }>('/walker/requests')).data); } catch {} setBusy(false); };
  useFocusEffect(useCallback(() => { load(); const t = setInterval(load, 20000); return () => clearInterval(t); }, []));

  const act = async (b: Booking, action: 'accept' | 'decline') => {
    setActing(b.code + action);
    try {
      await api(`/walker/jobs/${b.code}/${action}`, { method: 'POST' });
      if (action === 'accept') { Alert.alert('Walk accepted! 🎉', `${b.pet.name} is counting on you.`); router.push(`/walker/job/${b.code}`); }
      load();
    } catch (e: any) { Alert.alert('Oops', e.message); load(); }
    setActing(null);
  };

  return (
    <Screen refreshing={busy} onRefresh={load}>
      <T h={1}>Walk requests ⚡</T>
      {items?.length === 0 ? <Empty emoji="🐕‍🦺" title="No requests right now" text="Stay online. New requests show up here and as notifications." /> : null}
      {items?.map((b, i) => (
        <PopIn key={b.code} delay={i * 50}>
          <Card>
            <Row style={{ alignItems: 'flex-start' }}>
              <Avatar uri={b.pet.photo} text={b.pet.emoji} bg={C.sun} size={58} />
              <View style={{ flex: 1, gap: 3 }}>
                <Row style={{ flexWrap: 'wrap', gap: 6 }}><T h={3}>{b.pet.name}</T>{b.type === 'instant' ? <Pill label="⚡ Instant" color={C.sun} /> : null}{b.surge_multiplier > 1 ? <Pill label="🔥 Surge" color={C.coral} text="#fff" /> : null}</Row>
                <T muted style={{ fontSize: 13 }}>{b.pet.type} · {b.pet.breed || 'Mixed'} · {b.pet.size}</T>
                <T bold style={{ fontSize: 13 }}>🕒 {b.start_label} · {b.hours}h</T>
                <T bold style={{ fontSize: 13 }}>📍 {b.area}</T>
              </View>
              <View style={{ alignItems: 'flex-end' }}><Text style={{ fontFamily: F.display, fontSize: 22, color: C.coral }}>{money(b.walker_earning)}</Text><T muted style={{ fontSize: 11 }}>you earn</T></View>
            </Row>
            <Row style={{ marginTop: 12 }}>
              <Button title="Accept ✔" kind="mint" style={{ flex: 1 }} loading={acting === b.code + 'accept'} onPress={() => act(b, 'accept')} />
              <Button title="Details" kind="white" small onPress={() => router.push(`/walker/job/${b.code}`)} />
              <Button title="✕" kind="white" small loading={acting === b.code + 'decline'} onPress={() => act(b, 'decline')} />
            </Row>
          </Card>
        </PopIn>
      ))}
    </Screen>
  );
}
