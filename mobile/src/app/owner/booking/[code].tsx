import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { Alert, Linking, Pressable, Text, View } from 'react-native';
import { LiveMap } from '../../../components/LiveMap';
import { Avatar, Button, Card, Input, Loading, Pill, Row, Screen, Stars, T } from '../../../components/ui';
import { api, Booking, money } from '../../../lib/api';
import { useAuth } from '../../../lib/auth';
import { C, F } from '../../../lib/theme';

const STEPS = ['Finding', 'Assigned', 'Walking', 'Done'];
const STEP_OF: Record<string, number> = { searching: 1, accepted: 2, ongoing: 3, completed: 4 };

export default function BookingScreen() {
  const { code } = useLocalSearchParams<{ code: string }>();
  const { config } = useAuth();
  const [b, setB] = useState<Booking | null>(null);
  const [busy, setBusy] = useState(false);
  const [stars, setStars] = useState(0);
  const [comment, setComment] = useState('');

  const load = async () => { try { setB((await api(`/owner/bookings/${code}`)).booking); } catch (e: any) { Alert.alert('Oops', e.message); } };
  useFocusEffect(useCallback(() => { load(); }, [code]));
  useEffect(() => {
    if (!b || !['searching', 'accepted', 'ongoing'].includes(b.status)) return;
    const t = setInterval(load, 20000);
    return () => clearInterval(t);
  }, [b?.status]);

  if (!b) return <Loading />;
  const cur = STEP_OF[b.status] ?? 0;

  const cancel = () => Alert.alert('Cancel booking?', `Free until ${config?.free_cancel_hours ?? 2}h before the start or before a walker accepts. After that a late fee applies.`, [
    { text: 'Keep it' },
    { text: 'Cancel booking', style: 'destructive', onPress: async () => {
      setBusy(true);
      try { const r = await api(`/owner/bookings/${code}/cancel`, { method: 'POST' }); setB(r.booking); Alert.alert('Cancelled', r.refund > 0 ? `Refund of ${money(r.refund)} started.` : 'Booking cancelled.'); } catch (e: any) { Alert.alert('Oops', e.message); }
      setBusy(false);
    } },
  ]);
  const rate = async () => {
    setBusy(true);
    try { await api(`/owner/bookings/${code}/rate`, { method: 'POST', body: { stars, comment } }); await load(); Alert.alert('Thanks for rating! ⭐'); } catch (e: any) { Alert.alert('Oops', e.message); }
    setBusy(false);
  };

  return (
    <Screen edges={['bottom']} onRefresh={load}>
      <Card>
        <Row>
          <Avatar uri={b.pet.photo} text={b.pet.emoji} bg={C.sun} size={60} />
          <View style={{ flex: 1 }}>
            <T muted style={{ fontSize: 12 }}>#{b.code}</T>
            <T h={2}>{b.pet.name}'s walk</T>
            <Row style={{ gap: 6 }}><Pill status={b.status} label={b.status_label} />{b.type === 'instant' ? <Pill label="⚡ Instant" color={C.sun} /> : null}</Row>
          </View>
        </Row>
        {cur > 0 ? (
          <Row style={{ marginTop: 16, gap: 4 }}>
            {STEPS.map((s, i) => (
              <View key={s} style={{ flex: 1, alignItems: 'center', gap: 4 }}>
                <View style={{ height: 10, alignSelf: 'stretch', borderRadius: 99, borderWidth: 2, borderColor: C.ink, backgroundColor: cur > i ? C.mint : C.cream }} />
                <Text style={{ fontFamily: F.displayMed, fontSize: 11, color: cur > i ? C.ink : C.muted }}>{s}</Text>
              </View>
            ))}
          </Row>
        ) : null}
      </Card>

      {b.status === 'pending_payment' ? (
        <Card color={C.sun2}><T h={3}>💳 Payment pending</T><T>Complete payment to send this request to walkers.</T><Button title={`Pay ${money(b.total)}`} style={{ marginTop: 10 }} onPress={() => router.push({ pathname: '/owner/pay', params: { code: b.code } })} /></Card>
      ) : null}
      {b.status === 'searching' ? <SearchingCard b={b} /> : null}

      {b.walker && ['accepted', 'ongoing', 'completed'].includes(b.status) ? (
        <Card style={{ gap: 12 }}>
          <Row>
            <Avatar uri={b.walker.avatar} text={b.walker.initials} size={58} />
            <View style={{ flex: 1 }}><T muted style={{ fontSize: 12 }}>Your walker</T><T h={3}>{b.walker.name}</T><Stars value={b.walker.rating} count={b.walker.reviews} /></View>
            {b.walker.phone ? <Button title="📞" kind="mint" small onPress={() => Linking.openURL(`tel:+91${b.walker!.phone}`)} /> : null}
          </Row>
          {b.status === 'accepted' && b.start_otp ? (
            <View style={{ borderWidth: 3, borderStyle: 'dashed', borderColor: C.ink, borderRadius: 18, padding: 14, alignItems: 'center', backgroundColor: C.cream }}>
              <T h={3}>Share this OTP when the walker arrives</T>
              <Row style={{ marginTop: 8 }}>{b.start_otp.split('').map((d, i) => <View key={i} style={{ width: 52, height: 58, borderWidth: 3, borderColor: C.ink, borderRadius: 14, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center' }}><Text style={{ fontFamily: F.display, fontSize: 28 }}>{d}</Text></View>)}</Row>
            </View>
          ) : null}
        </Card>
      ) : null}

      {config?.maps_key && (['accepted', 'ongoing'].includes(b.status) || (b.status === 'completed' && (b.distance_km ?? 0) > 0)) ? (
        <Card flat style={{ padding: 4, height: 360, overflow: 'hidden' }}>
          <LiveMap key={b.status} apiKey={config.maps_key} code={b.code} live={b.status !== 'completed'} onStatus={() => load()}
            home={b.lat && b.lng ? { lat: Number(b.lat), lng: Number(b.lng) } : null} />
        </Card>
      ) : null}

      {b.can_rate ? (
        <Card style={{ gap: 10 }}>
          <T h={2}>How was {b.walker?.name}? ⭐</T>
          <Row>{[1, 2, 3, 4, 5].map((i) => <Pressable key={i} onPress={() => setStars(i)}><Text style={{ fontSize: 42, color: stars >= i ? C.coral : '#d8d3c4' }}>★</Text></Pressable>)}</Row>
          <Input value={comment} onChangeText={setComment} placeholder="Say something nice (optional)" multiline maxLength={500} />
          <Button title="Submit rating" onPress={rate} disabled={!stars} loading={busy} />
        </Card>
      ) : null}
      {b.ratings.length ? <Card flat>{b.ratings.map((r, i) => <T key={i}><T bold>{r.from === 'owner' ? 'You' : 'Walker'}</T> gave <Text style={{ color: C.coral }}>{'★'.repeat(r.stars)}</Text> {r.comment ?? ''}</T>)}</Card> : null}

      <Card flat style={{ gap: 6 }}>
        <Row style={{ justifyContent: 'space-between' }}><T muted>Start</T><T bold>{b.start_label}</T></Row>
        <Row style={{ justifyContent: 'space-between' }}><T muted>Duration</T><T bold>{b.hours} hr</T></Row>
        <Row style={{ justifyContent: 'space-between' }}><T muted>Area</T><T bold>{b.area}</T></Row>
        <T muted>Address</T><T bold>{b.address}</T>
        <View style={{ borderTopWidth: 2, borderStyle: 'dashed', borderColor: C.ink, marginTop: 6, paddingTop: 8, gap: 4 }}>
          <Row style={{ justifyContent: 'space-between' }}><T muted>{money(b.hourly_rate)} × {b.hours}h{b.surge_multiplier > 1 ? ` × ${b.surge_multiplier} surge` : ''}</T><T bold>{money(b.subtotal)}</T></Row>
          {b.tax > 0 ? <Row style={{ justifyContent: 'space-between' }}><T muted>Taxes</T><T bold>{money(b.tax)}</T></Row> : null}
          <Row style={{ justifyContent: 'space-between' }}><T h={3}>Total</T><T h={2}>{money(b.total)}</T></Row>
          <Row style={{ justifyContent: 'space-between' }}><T muted>Payment</T><Pill label={b.payment_status} /></Row>
        </View>
      </Card>
      {b.can_cancel ? <Button title="Cancel booking" kind="white" onPress={cancel} loading={busy} /> : null}
    </Screen>
  );
}

function SearchingCard({ b }: { b: Booking }) {
  const e = b.search;
  const [left, setLeft] = useState(e?.seconds_left ?? 0);
  useEffect(() => { setLeft(e?.seconds_left ?? 0); }, [e?.deadline, e?.seconds_left]);
  useEffect(() => { const t = setInterval(() => setLeft((l) => Math.max(0, l - 1)), 1000); return () => clearInterval(t); }, []);
  const pct = e ? Math.max(3, 100 - (left / Math.max(1, e.total_seconds)) * 100) : 0;
  return (
    <Card style={{ alignItems: 'center', gap: 8 }}>
      <Text style={{ fontSize: 50 }}>🔎</Text>
      <T h={2}>Finding your walker…</T>
      <T muted style={{ textAlign: 'center' }}>We've pinged walkers near you. Hang tight!</T>
      {e ? (
        <>
          <View style={{ alignSelf: 'stretch', backgroundColor: C.sun, borderRadius: 16, borderWidth: 2, borderColor: C.ink, padding: 12 }}>
            <T style={{ fontSize: 12 }} bold>⏱️ Estimated time to find a walker</T>
            <Text style={{ fontFamily: F.display, fontSize: 26, color: C.ink }}>{e.eta_label}</Text>
            {e.arrive_minutes ? <T style={{ fontSize: 12 }}>Walker reaches you ~{e.arrive_minutes} min after accepting</T> : null}
          </View>
          <View style={{ alignSelf: 'stretch', borderRadius: 16, borderWidth: 2, borderColor: C.ink, padding: 12, gap: 6 }}>
            <T muted style={{ fontSize: 12 }} bold>🔎 We keep searching until</T>
            <Text style={{ fontFamily: F.display, fontSize: 22, color: C.ink }}>{e.deadline_label}</Text>
            <View style={{ height: 10, borderRadius: 6, borderWidth: 2, borderColor: C.ink, overflow: 'hidden', backgroundColor: C.cream }}>
              <View style={{ width: `${pct}%`, height: '100%', backgroundColor: C.coral }} />
            </View>
            {left < 3600 ? <T muted style={{ fontSize: 12 }}>{Math.floor(left / 60)} min {String(left % 60).padStart(2, '0')} s left</T> : null}
          </View>
          <T muted style={{ fontSize: 12, textAlign: 'center' }}>If no walker is available by then, the booking is cancelled and your payment is refunded within 2 days.</T>
        </>
      ) : null}
    </Card>
  );
}
