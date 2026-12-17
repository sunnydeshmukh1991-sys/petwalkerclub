import * as Location from 'expo-location';
import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, Alert, Pressable, ScrollView, Text, View } from 'react-native';
import { Avatar, Button, Card, Chip, Input, Row, Screen, T } from '../../../components/ui';
import { api, money, Pet, User } from '../../../lib/api';
import { useAuth } from '../../../lib/auth';
import { C, F } from '../../../lib/theme';

type Quote = { hourly_rate: number; surge_multiplier: number; surge_names: string[]; subtotal: number; tax: number; total: number };
type W = User & { experience: number; bio: string | null; online: boolean };

const pad = (n: number) => String(n).padStart(2, '0');
const W_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const M_NAMES = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

export default function Book() {
  const params = useLocalSearchParams<{ type?: string; pet?: string }>();
  const { config } = useAuth();
  const [pets, setPets] = useState<Pet[]>([]);
  const [petId, setPetId] = useState<number | null>(null);
  const [type, setType] = useState<'instant' | 'scheduled'>('instant');
  const [date, setDate] = useState<string>('');
  const [time, setTime] = useState<string | null>(null);
  const [hours, setHours] = useState(1);
  const [areaId, setAreaId] = useState<number | null>(null);
  const [address, setAddress] = useState('');
  const [coords, setCoords] = useState<{ lat: number; lng: number } | null>(null);
  const [notes, setNotes] = useState('');
  const [walkerId, setWalkerId] = useState<number | null>(null);
  const [quote, setQuote] = useState<Quote | null>(null);
  const [walkers, setWalkers] = useState<W[]>([]);
  const [startLabel, setStartLabel] = useState('');
  const [loading, setLoading] = useState(false);
  const [busy, setBusy] = useState(false);
  const seq = useRef(0);

  const minH = config?.min_hours ?? 1, maxH = config?.max_hours ?? 8;
  const days = useMemo(() => {
    const out = [];
    for (let i = 0; i <= (config?.days_ahead ?? 14); i++) {
      const d = new Date(); d.setDate(d.getDate() + i);
      out.push({ v: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`, w: i === 0 ? 'Today' : i === 1 ? 'Tmrw' : W_NAMES[d.getDay()], d: d.getDate(), m: M_NAMES[d.getMonth()] });
    }
    return out;
  }, [config]);
  const slots = useMemo(() => {
    const out: { v: string; l: string }[] = [];
    const now = new Date(); const nowMin = now.getHours() * 60 + now.getMinutes() + 45;
    for (let m = 6 * 60; m <= 21 * 60; m += 30) {
      if (date === days[0]?.v && m < nowMin) continue;
      const h = Math.floor(m / 60), mm = m % 60;
      out.push({ v: `${pad(h)}:${pad(mm)}`, l: `${h % 12 || 12}${mm ? ':30' : ''} ${h < 12 ? 'am' : 'pm'}` });
    }
    return out;
  }, [date, days]);

  useFocusEffect(useCallback(() => {
    api<{ data: Pet[] }>('/owner/pets').then((r) => {
      setPets(r.data);
      const want = Number(params.pet);
      setPetId((cur) => (r.data.some((p) => p.id === want) ? want : cur ?? (r.data.length === 1 ? r.data[0].id : null)));
    }).catch(() => {});
    if (params.type === 'scheduled' || params.type === 'instant') setType(params.type);
  }, [params.pet, params.type]));

  useEffect(() => { if (!date && days.length) setDate(slotsFor(days[0].v).length ? days[0].v : days[1].v); }, [days]);
  useEffect(() => { if (!slots.some((s) => s.v === time)) setTime(slots[0]?.v ?? null); }, [slots]);
  useEffect(() => { if (!areaId && config?.areas.length === 1) setAreaId(config.areas[0].id); }, [config]);

  function slotsFor(d: string) {
    const now = new Date(); const nowMin = now.getHours() * 60 + now.getMinutes() + 45;
    return d === days[0]?.v ? Array.from({ length: 31 }, (_, i) => 360 + i * 30).filter((m) => m >= nowMin) : [1];
  }

  const ready = !!(petId && areaId && (type === 'instant' || (date && time)));
  const payload = () => ({ pet_id: petId, area_id: areaId, type, hours, start_at: type === 'scheduled' ? `${date} ${time}` : null });

  useEffect(() => {
    if (!ready) { setQuote(null); return; }
    const my = ++seq.current;
    setLoading(true);
    api('/owner/quote', { method: 'POST', body: payload() })
      .then((r) => { if (my !== seq.current) return; setQuote(r.quote); setWalkers(r.walkers); setStartLabel(r.start_label); if (walkerId && !r.walkers.some((w: W) => w.id === walkerId)) setWalkerId(null); })
      .catch((e) => { if (my === seq.current) { setQuote(null); Alert.alert('Oops', e.message); } })
      .finally(() => { if (my === seq.current) setLoading(false); });
  }, [petId, areaId, type, date, time, hours]);

  const locate = async () => {
    const { status } = await Location.requestForegroundPermissionsAsync();
    if (status !== 'granted') return Alert.alert('Location needed', 'Allow location to fill your address.');
    try {
      const p = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High });
      setCoords({ lat: p.coords.latitude, lng: p.coords.longitude });
      const [a] = await Location.reverseGeocodeAsync({ latitude: p.coords.latitude, longitude: p.coords.longitude });
      if (a) setAddress([a.name, a.street, a.district, a.city, a.postalCode].filter(Boolean).join(', '));
    } catch { Alert.alert('Could not get your location'); }
  };

  const submit = async () => {
    if (address.trim().length < 5) return Alert.alert('Address needed', 'Add your pickup address.');
    setBusy(true);
    try {
      const r = await api('/owner/bookings', { method: 'POST', body: { ...payload(), walker_id: walkerId, address, lat: coords?.lat, lng: coords?.lng, instructions: notes } });
      router.push({ pathname: '/owner/pay', params: { code: r.booking.code } });
    } catch (e: any) { Alert.alert('Could not book', e.message); }
    setBusy(false);
  };

  if (pets.length === 0) {
    return <Screen><T h={1}>Book a walk 🦮</T><Card><T>Add your pet first, then book a walk 🐶</T><Button title="Add pet" style={{ marginTop: 12 }} onPress={() => router.push('/owner/pet')} /></Card></Screen>;
  }

  return (
    <Screen>
      <T h={1}>Book a walk 🦮</T>
      <Card style={{ gap: 10 }}>
        <T h={3}><Text style={{ color: C.coral }}>1.</Text> Who's going out?</T>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
          {pets.map((p) => (
            <Pressable key={p.id} onPress={() => setPetId(p.id)} style={{ width: 96, alignItems: 'center', padding: 10, borderRadius: 18, borderWidth: 3, borderColor: C.ink, backgroundColor: petId === p.id ? C.ink : C.white }}>
              <Avatar uri={p.photo} text={p.emoji} bg={C.sun} size={50} />
              <Text numberOfLines={1} style={{ fontFamily: F.display, marginTop: 4, color: petId === p.id ? C.sun : C.ink }}>{p.name}</Text>
            </Pressable>
          ))}
        </ScrollView>
      </Card>

      <Card style={{ gap: 12 }}>
        <T h={3}><Text style={{ color: C.coral }}>2.</Text> When?</T>
        <Row>
          {(['instant', 'scheduled'] as const).map((t) => (
            <Pressable key={t} onPress={() => setType(t)} style={{ flex: 1, padding: 12, borderRadius: 18, borderWidth: 3, borderColor: C.ink, backgroundColor: type === t ? C.sun : C.white }}>
              <Text style={{ fontSize: 26 }}>{t === 'instant' ? '⚡' : '📅'}</Text>
              <T h={3}>{t === 'instant' ? 'Right now' : 'Schedule'}</T>
              <T muted style={{ fontSize: 12 }}>{t === 'instant' ? `Walker in ~${config?.instant_lead_minutes ?? 30} min` : 'Pick date & time'}</T>
            </Pressable>
          ))}
        </Row>
        {type === 'scheduled' ? (
          <>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
              {days.map((d) => (
                <Pressable key={d.v} onPress={() => setDate(d.v)} style={{ width: 62, paddingVertical: 8, alignItems: 'center', borderRadius: 16, borderWidth: 3, borderColor: C.ink, backgroundColor: date === d.v ? C.ink : C.white }}>
                  <Text style={{ fontFamily: F.bodyHeavy, fontSize: 11, color: date === d.v ? C.sun : C.ink }}>{d.w}</Text>
                  <Text style={{ fontFamily: F.display, fontSize: 22, color: date === d.v ? C.sun : C.ink }}>{d.d}</Text>
                  <Text style={{ fontFamily: F.body, fontSize: 11, color: date === d.v ? C.sun : C.ink }}>{d.m}</Text>
                </Pressable>
              ))}
            </ScrollView>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
              {slots.length === 0 ? <T muted>No slots left today. Pick another day.</T> : slots.map((s) => <Chip key={s.v} label={s.l} on={time === s.v} onPress={() => setTime(s.v)} />)}
            </View>
          </>
        ) : null}
        <T style={{ fontFamily: F.displayMed }}>How long?</T>
        <Row>
          <Button title="−" kind="white" small onPress={() => setHours(Math.max(minH, hours - 1))} disabled={hours <= minH} />
          <T style={{ fontFamily: F.display, fontSize: 28, minWidth: 90, textAlign: 'center' }}>{hours} {hours > 1 ? 'hrs' : 'hr'}</T>
          <Button title="＋" kind="white" small onPress={() => setHours(Math.min(maxH, hours + 1))} disabled={hours >= maxH} />
        </Row>
      </Card>

      <Card style={{ gap: 12 }}>
        <T h={3}><Text style={{ color: C.coral }}>3.</Text> Where?</T>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          {config?.areas.map((a) => <Chip key={a.id} label={`📍 ${a.name}`} on={areaId === a.id} onPress={() => setAreaId(a.id)} />)}
          {config?.areas.length === 0 ? <T muted>We're not live in any area yet.</T> : null}
        </View>
        <Input label="Pickup address" value={address} onChangeText={setAddress} placeholder="Flat, building, street, landmark" multiline maxLength={500} />
        <Button title={coords ? 'Location set ✔' : 'Use my location'} icon="📍" kind="white" small onPress={locate} />
        <Input label="Instructions (optional)" value={notes} onChangeText={setNotes} placeholder="Gate code, leash location, favourite route…" multiline maxLength={1000} />
      </Card>

      <Card style={{ gap: 10 }}>
        <Row style={{ justifyContent: 'space-between' }}><T h={3}><Text style={{ color: C.coral }}>4.</Text> Pick a walker</T>{loading ? <ActivityIndicator color={C.coral} /> : quote ? <T muted>{walkers.length} available</T> : null}</Row>
        {!ready ? <T muted>Choose pet, time and area to see walkers 👀</T> : (
          <>
            <Pressable onPress={() => setWalkerId(null)} style={{ padding: 12, borderRadius: 18, borderWidth: 3, borderColor: C.ink, backgroundColor: walkerId === null ? C.mint : C.white }}>
              <T h={3} style={{ color: walkerId === null ? '#fff' : C.ink }}>✨ Auto-match me</T>
              <T style={{ color: walkerId === null ? '#fff' : C.muted, fontSize: 13 }}>Fastest. We'll ask the best-rated walkers nearby.</T>
            </Pressable>
            {walkers.map((w) => (
              <Pressable key={w.id} onPress={() => setWalkerId(w.id)} style={{ padding: 12, borderRadius: 18, borderWidth: 3, borderColor: C.ink, backgroundColor: walkerId === w.id ? C.ink : C.white }}>
                <Row>
                  <Avatar uri={w.avatar} text={w.initials} size={50} />
                  <View style={{ flex: 1 }}>
                    <Text style={{ fontFamily: F.display, fontSize: 17, color: walkerId === w.id ? C.sun : C.ink }}>{w.name} {w.online ? '🟢' : ''}</Text>
                    <Text style={{ fontFamily: F.body, color: walkerId === w.id ? C.cream : C.muted, fontSize: 13 }}>★ {w.reviews ? `${w.rating.toFixed(1)} (${w.reviews})` : 'New'} · {w.experience} yr exp</Text>
                    {w.bio ? <Text numberOfLines={1} style={{ fontFamily: F.body, color: walkerId === w.id ? C.cream : C.muted, fontSize: 12 }}>{w.bio}</Text> : null}
                  </View>
                </Row>
              </Pressable>
            ))}
            {!loading && quote && walkers.length === 0 ? <T muted>😴 No walker is free for this exact slot. Book anyway and we'll notify walkers as they come online, or try another time.</T> : null}
          </>
        )}
      </Card>

      {quote ? (
        <Card color={C.ink} style={{ gap: 6 }}>
          <Row style={{ justifyContent: 'space-between' }}><Text style={{ color: C.cream, fontFamily: F.body }}>When</Text><Text style={{ color: C.sun, fontFamily: F.bodyHeavy }}>{startLabel}</Text></Row>
          <Row style={{ justifyContent: 'space-between' }}><Text style={{ color: C.cream, fontFamily: F.body }}>Rate</Text><Text style={{ color: C.sun, fontFamily: F.bodyHeavy }}>{money(quote.hourly_rate)}/hr × {hours}</Text></Row>
          {quote.surge_multiplier > 1 ? <Row style={{ justifyContent: 'space-between' }}><Text style={{ color: C.coral, fontFamily: F.bodyHeavy }}>⚡ Surge {quote.surge_names.join(', ')}</Text><Text style={{ color: C.coral, fontFamily: F.bodyHeavy }}>×{quote.surge_multiplier}</Text></Row> : null}
          {quote.tax > 0 ? <Row style={{ justifyContent: 'space-between' }}><Text style={{ color: C.cream }}>Taxes</Text><Text style={{ color: C.sun }}>{money(quote.tax)}</Text></Row> : null}
          <Row style={{ justifyContent: 'space-between', marginTop: 6 }}><Text style={{ color: C.cream, fontFamily: F.display, fontSize: 18 }}>Total</Text><Text style={{ color: C.sun, fontFamily: F.display, fontSize: 30 }}>{money(quote.total)}</Text></Row>
          <Button title="Continue to pay →" onPress={submit} loading={busy} disabled={address.trim().length < 5} style={{ marginTop: 8 }} />
          <Text style={{ color: C.cream, fontSize: 11, textAlign: 'center', fontFamily: F.body }}>🔒 Secure payment by Cashfree · Free cancellation up to {config?.free_cancel_hours}h before</Text>
          <View style={{ marginTop: 6, borderWidth: 1.5, borderStyle: 'dashed', borderColor: C.cream, borderRadius: 14, padding: 10 }}>
            <Text style={{ color: C.cream, fontSize: 12, fontFamily: F.body, lineHeight: 17 }}><Text style={{ fontFamily: F.bodyHeavy }}>ℹ️ Please note: </Text>Booking is accepted subject to availability of the walker. If no walker is available, your payment will be refunded within 2 days.</Text>
          </View>
        </Card>
      ) : null}
    </Screen>
  );
}
