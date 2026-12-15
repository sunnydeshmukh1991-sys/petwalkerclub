import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { Pressable, Switch, Text, View } from 'react-native';
import { BookingCard } from '../../../components/BookingCard';
import { Avatar, Card, Empty, Floaty, PopIn, Row, Screen, Stars, T } from '../../../components/ui';
import { api, Booking, money } from '../../../lib/api';
import { useAuth } from '../../../lib/auth';
import { C, F } from '../../../lib/theme';
import { useWalkerLocation } from '../../../lib/useWalkerLocation';

type Home = { is_online: boolean; open_requests: number; stats: { today: number; month: number; walks: number; pending_payout: number } };

export default function WalkerHome() {
  const { user } = useAuth();
  const [h, setH] = useState<Home | null>(null);
  const [jobs, setJobs] = useState<Booking[]>([]);
  const [busy, setBusy] = useState(false);
  const load = async () => {
    setBusy(true);
    try { const [a, b] = await Promise.all([api<Home>('/walker/home'), api<{ data: Booking[] }>('/walker/jobs')]); setH(a); setJobs(b.data); } catch {}
    setBusy(false);
  };
  useFocusEffect(useCallback(() => { load(); const t = setInterval(load, 30000); return () => clearInterval(t); }, []));
  useWalkerLocation(!!h?.is_online);

  const toggle = async (v: boolean) => {
    setH((x) => (x ? { ...x, is_online: v } : x));
    try { const r = await api('/walker/online', { method: 'POST', body: { online: v } }); setH((x) => (x ? { ...x, is_online: r.online } : x)); } catch { load(); }
  };
  const on = !!h?.is_online;

  return (
    <Screen refreshing={busy} onRefresh={load}>
      <Row style={{ justifyContent: 'space-between' }}>
        <T h={2}>Hi {user?.name.split(' ')[0]} 👋</T>
        <Pressable onPress={() => router.push('/notifications')}><Text style={{ fontSize: 26 }}>🔔</Text></Pressable>
      </Row>
      <PopIn>
        <Card color={on ? C.mint : C.white} style={{ minHeight: 170, overflow: 'hidden' }}>
          <T h={1} style={{ color: on ? '#fff' : C.ink }}>{on ? "You're online!" : "You're offline"}</T>
          <T style={{ color: on ? '#fff' : C.muted, maxWidth: '70%' }}>{on ? 'Instant requests near you will ping you.' : 'Go online to get instant walk requests.'}</T>
          <Row style={{ marginTop: 16, zIndex: 2 }}>
            <Switch value={on} onValueChange={toggle} trackColor={{ true: C.ink, false: '#d8d3c4' }} thumbColor={on ? C.sun : '#fff'} style={{ transform: [{ scale: 1.3 }] }} />
            <Text style={{ fontFamily: F.display, fontSize: 18, color: on ? '#fff' : C.ink, marginLeft: 8 }}>{on ? 'ONLINE' : 'OFFLINE'}</Text>
          </Row>
          <Floaty style={{ position: 'absolute', right: -4, bottom: -8 }}><Text style={{ fontSize: 76 }}>{on ? '🦮' : '😴'}</Text></Floaty>
        </Card>
      </PopIn>
      <Card color={C.sun2} onPress={() => router.push('/walker/requests')}>
        <Row><Text style={{ fontSize: 36 }}>⚡</Text><View style={{ flex: 1 }}><T style={{ fontFamily: F.display, fontSize: 40 }}>{h?.open_requests ?? 0}</T><T h={3}>open requests for you →</T></View></Row>
      </Card>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 10 }}>
        {[['☀️', 'Today', money(h?.stats.today ?? 0)], ['📆', 'This month', money(h?.stats.month ?? 0)], ['🐾', 'Walks done', String(h?.stats.walks ?? 0)], ['💰', 'Pending payout', money(h?.stats.pending_payout ?? 0)]].map(([e, l, v]) => (
          <View key={l} style={{ width: '48%' }}><Card flat><Text style={{ fontSize: 22 }}>{e}</Text><T muted style={{ fontSize: 13 }}>{l}</T><T style={{ fontFamily: F.display, fontSize: 24 }}>{v}</T></Card></View>
        ))}
      </View>
      <Card flat><Row><Avatar uri={user?.avatar} text={user?.initials} /><View><T h={3}>Your rating</T><Stars value={user?.rating ?? 0} count={user?.reviews} /></View></Row></Card>
      <T h={2}>Upcoming walks</T>
      {jobs.length === 0 ? <Empty emoji="🎾" title="No walks lined up" text="Accept requests to fill your schedule." /> : jobs.map((b) => <BookingCard key={b.code} b={b} walkerView onPress={() => router.push(`/walker/job/${b.code}`)} />)}
    </Screen>
  );
}
