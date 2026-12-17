import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { Alert, Linking, Pressable, Text, TextInput, View } from 'react-native';
import { Avatar, Button, Card, Input, Loading, Pill, Row, Screen, Stars, T, s } from '../../../components/ui';
import { ageLabel, api, Booking, money } from '../../../lib/api';
import { C, F } from '../../../lib/theme';
import { useWalkerLocation } from '../../../lib/useWalkerLocation';
import { startWalkTracking, stopWalkTracking } from '../../../lib/walkTracking';

export default function Job() {
  const { code } = useLocalSearchParams<{ code: string }>();
  const [b, setB] = useState<Booking | null>(null);
  const [isOpen, setIsOpen] = useState(false);
  const [otp, setOtp] = useState('');
  const [busy, setBusy] = useState<string | null>(null);
  const [stars, setStars] = useState(0);
  const [comment, setComment] = useState('');
  const [secs, setSecs] = useState(0);

  const load = async () => {
    try { const r = await api(`/walker/jobs/${code}`); setB(r.booking); setIsOpen(r.is_open); }
    catch (e: any) { Alert.alert('Not available', e.message); router.back(); }
  };
  useFocusEffect(useCallback(() => { load(); }, [code]));
  const [gps, setGps] = useState<'background' | 'foreground' | 'denied' | null>(null);
  const ongoing = b?.status === 'ongoing' && !isOpen;
  // On the way: share every 10 s while the app is open. During the walk: every 5 s, also with screen off.
  useWalkerLocation((b?.status === 'accepted' && !isOpen) || (ongoing && gps !== 'background'), ongoing ? 5 : 10);
  useEffect(() => {
    if (!b) return;
    if (ongoing) startWalkTracking().then(setGps).catch(() => setGps('foreground'));
    else if (b.status !== 'accepted') { stopWalkTracking(); setGps(null); }
  }, [b?.status, isOpen]);
  useEffect(() => {
    if (b?.status !== 'ongoing') return;
    const start = new Date(b.started_at ?? Date.now()).getTime();
    const t = setInterval(() => setSecs(Math.max(0, Math.floor((Date.now() - start) / 1000))), 1000);
    return () => clearInterval(t);
  }, [b?.status]);

  if (!b) return <Loading />;
  const mine = !isOpen;

  const act = async (action: string, body?: any) => {
    setBusy(action);
    try {
      const r = await api(`/walker/jobs/${code}/${action}`, { method: 'POST', body });
      if (action === 'decline' || action === 'release') { router.back(); return; }
      if (action === 'complete') stopWalkTracking();
      setB(r.booking); setIsOpen(false);
      if (action === 'accept') Alert.alert('Walk accepted! 🎉');
      if (action === 'complete') Alert.alert('Walk completed 🏆', 'Great job! Rate the pet parent below.');
    } catch (e: any) { Alert.alert('Oops', e.message); }
    setBusy(null);
  };
  const rate = async () => {
    setBusy('rate');
    try { await api(`/walker/jobs/${code}/rate`, { method: 'POST', body: { stars, comment } }); await load(); Alert.alert('Thanks for rating! ⭐'); } catch (e: any) { Alert.alert('Oops', e.message); }
    setBusy(null);
  };
  const hhmmss = [Math.floor(secs / 3600), Math.floor((secs % 3600) / 60), secs % 60].map((n) => String(n).padStart(2, '0')).join(':');

  return (
    <Screen edges={['bottom']} onRefresh={load}>
      <Card>
        <Row>
          <Avatar uri={b.pet.photo} text={b.pet.emoji} bg={C.sun} size={70} />
          <View style={{ flex: 1, gap: 2 }}>
            <T muted style={{ fontSize: 12 }}>#{b.code}</T>
            <T h={2}>{b.pet.name}</T>
            <T muted>{b.pet.type} · {b.pet.breed || 'Mixed'} · {b.pet.size}{ageLabel(b.pet) ? ` · ${ageLabel(b.pet)}` : ''}</T>
            {mine ? <Pill status={b.status} label={b.status_label} /> : <Pill status="searching" label="Open request" />}
          </View>
        </Row>
        {b.pet.notes ? <View style={{ backgroundColor: C.cream, borderRadius: 16, padding: 12, marginTop: 12 }}><T h={3}>🐾 About {b.pet.name}</T><T>{b.pet.notes}</T></View> : null}
        {b.instructions ? <View style={{ backgroundColor: C.cream, borderRadius: 16, padding: 12, marginTop: 8 }}><T h={3}>📝 Owner's instructions</T><T>{b.instructions}</T></View> : null}
      </Card>

      <Card flat style={{ gap: 6 }}>
        <Row style={{ justifyContent: 'space-between' }}><T muted>Start</T><T bold>{b.start_label}</T></Row>
        <Row style={{ justifyContent: 'space-between' }}><T muted>Duration</T><T bold>{b.hours} hr</T></Row>
        <Row style={{ justifyContent: 'space-between' }}><T muted>Area</T><T bold>{b.area}</T></Row>
        <Row style={{ justifyContent: 'space-between' }}><T h={3}>You earn</T><Text style={{ fontFamily: F.display, fontSize: 24, color: C.coral }}>{money(b.walker_earning)}</Text></Row>
      </Card>

      {isOpen ? (
        <Row>
          <Button title={`Accept & earn ${money(b.walker_earning)}`} kind="mint" style={{ flex: 1 }} loading={busy === 'accept'} onPress={() => act('accept')} />
          <Button title="Decline" kind="white" small loading={busy === 'decline'} onPress={() => act('decline')} />
        </Row>
      ) : null}

      {mine && ['accepted', 'ongoing'].includes(b.status) ? (
        <Card style={{ gap: 10 }}>
          <Row>
            <Avatar uri={b.owner.avatar} text={b.owner.initials} />
            <View style={{ flex: 1 }}><T h={3}>{b.owner.name}</T><Stars value={b.owner.rating} count={b.owner.reviews} /></View>
            {b.owner.phone ? <Button title="📞" kind="mint" small onPress={() => Linking.openURL(`tel:+91${b.owner.phone}`)} /> : null}
          </Row>
          <T bold>📍 {b.address}</T>
          <Button title="Open in Google Maps" icon="🧭" kind="white" small onPress={() => Linking.openURL(`https://www.google.com/maps/dir/?api=1&destination=${b.lat ? `${b.lat},${b.lng}` : encodeURIComponent(b.address ?? '')}`)} />
        </Card>
      ) : null}
      {isOpen ? <T muted style={{ textAlign: 'center' }}>Exact address and owner contact are shown after you accept.</T> : null}

      {mine && b.status === 'accepted' ? (
        <Card style={{ gap: 10 }}>
          <T h={2}>Start the walk 🔐</T>
          <T muted>Ask {b.owner.name} for the 4-digit OTP when you pick up {b.pet.name}.</T>
          <TextInput value={otp} onChangeText={(v) => setOtp(v.replace(/\D/g, ''))} maxLength={4} keyboardType="number-pad" placeholder="••••" placeholderTextColor="#aaa"
            style={[s.input, { textAlign: 'center', fontSize: 32, letterSpacing: 16, fontFamily: F.display, height: 64 }]} />
          <Button title="Start walk" onPress={() => act('start', { otp })} disabled={otp.length !== 4} loading={busy === 'start'} />
          <Pressable onPress={() => Alert.alert('Release this walk?', 'It goes back to other walkers.', [{ text: 'Keep it' }, { text: 'Release', style: 'destructive', onPress: () => act('release') }])}>
            <T muted style={{ textAlign: 'center', textDecorationLine: 'underline' }}>Can't make it? Release walk</T>
          </Pressable>
        </Card>
      ) : null}

      {mine && b.status === 'ongoing' ? (
        <Card color={C.lilac} style={{ alignItems: 'center', gap: 6 }}>
          <T h={3}>Walk in progress 🦮</T>
          <Text style={{ fontFamily: F.display, fontSize: 52, color: C.ink }}>{hhmmss}</Text>
          <T style={{ fontSize: 13 }}>of {b.hours}h</T>
          <T bold style={{ fontSize: 13, textAlign: 'center' }}>{gps === 'background' ? '🟢 Sharing live location (works with screen off)' : gps === 'foreground' ? '🟡 Sharing while the app is open. Allow location "All the time" for screen-off tracking.' : gps === 'denied' ? '🔴 Location is off. Turn it on so the pet parent can track the walk.' : '📡 Starting GPS…'}</T>
          {gps === 'foreground' || gps === 'denied' ? <Button title="Open settings" kind="white" small onPress={() => Linking.openSettings()} /> : null}
          <Button title="Finish walk ✅" kind="ink" style={{ alignSelf: 'stretch', marginTop: 6 }} loading={busy === 'complete'} onPress={() => act('complete')} />
        </Card>
      ) : null}

      {b.can_rate ? (
        <Card style={{ gap: 10 }}>
          <T h={2}>Rate {b.owner.name} ⭐</T>
          <Row>{[1, 2, 3, 4, 5].map((i) => <Pressable key={i} onPress={() => setStars(i)}><Text style={{ fontSize: 42, color: stars >= i ? C.coral : '#d8d3c4' }}>★</Text></Pressable>)}</Row>
          <Input value={comment} onChangeText={setComment} placeholder="How was the pet parent? (optional)" multiline maxLength={500} />
          <Button title="Submit rating" onPress={rate} disabled={!stars} loading={busy === 'rate'} />
        </Card>
      ) : null}
    </Screen>
  );
}
