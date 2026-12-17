import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { Pressable, ScrollView, Text, View } from 'react-native';
import { BookingCard } from '../../../components/BookingCard';
import { Avatar, Button, Card, Empty, Floaty, PopIn, Row, Screen, T } from '../../../components/ui';
import { ageLabel, api, Booking, Pet } from '../../../lib/api';
import { useAuth } from '../../../lib/auth';
import { C } from '../../../lib/theme';

export default function OwnerHome() {
  const { user } = useAuth();
  const [pets, setPets] = useState<Pet[]>([]);
  const [active, setActive] = useState<Booking[]>([]);
  const [busy, setBusy] = useState(false);
  const load = async () => {
    setBusy(true);
    try {
      const [p, b] = await Promise.all([api<{ data: Pet[] }>('/owner/pets'), api<{ data: Booking[] }>('/owner/bookings')]);
      setPets(p.data); setActive(b.data);
    } catch {}
    setBusy(false);
  };
  useFocusEffect(useCallback(() => { load(); }, []));

  return (
    <Screen refreshing={busy} onRefresh={load}>
      <Row style={{ justifyContent: 'space-between' }}>
        <T h={2}>Hey {user?.name.split(' ')[0]} 👋</T>
        <Pressable onPress={() => router.push('/notifications')}><Text style={{ fontSize: 26 }}>🔔</Text></Pressable>
      </Row>
      <PopIn>
        <Card color={C.coral} style={{ overflow: 'hidden', minHeight: 190 }}>
          <T h={1} style={{ color: '#fff' }}>Walkies time?</T>
          <T style={{ color: '#fff', marginTop: 4, maxWidth: '70%' }}>Book a verified walker now or schedule for later.</T>
          <Row style={{ marginTop: 18, zIndex: 2 }}>
            <Button title="Walk now" icon="⚡" kind="sun" small onPress={() => router.push({ pathname: '/owner/book', params: { type: 'instant' } })} />
            <Button title="Schedule" icon="📅" kind="white" small onPress={() => router.push({ pathname: '/owner/book', params: { type: 'scheduled' } })} />
          </Row>
          <Floaty style={{ position: 'absolute', right: -6, bottom: -10 }}><Text style={{ fontSize: 86 }}>🐕</Text></Floaty>
        </Card>
      </PopIn>
      <Card>
        <Row style={{ justifyContent: 'space-between' }}><T h={2}>My pets</T><Button title="＋ Add" small onPress={() => router.push('/owner/pet')} /></Row>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 14, paddingTop: 12 }}>
          {pets.length === 0 ? <T muted>No pets yet. Add your buddy to start booking 🐾</T> : pets.map((p) => (
            <Pressable key={p.id} onPress={() => router.push({ pathname: '/owner/pet', params: { id: String(p.id) } })} style={{ alignItems: 'center', width: 70 }}>
              <Avatar uri={p.photo} text={p.emoji} bg={C.sun} size={60} />
              <T h={3} numberOfLines={1} style={{ fontSize: 14, marginTop: 4 }}>{p.name}</T>
              {ageLabel(p) ? <T muted numberOfLines={2} style={{ fontSize: 11, textAlign: 'center' }}>{ageLabel(p)}</T> : null}
            </Pressable>
          ))}
        </ScrollView>
      </Card>
      <T h={2}>Active & upcoming</T>
      {active.length === 0 ? (
        <Empty emoji="🦴" title="No walks planned" text="Your pup is waiting by the door…"><Button title="Book a walk" onPress={() => router.push('/owner/book')} /></Empty>
      ) : active.map((b) => <BookingCard key={b.code} b={b} onPress={() => router.push(`/owner/booking/${b.code}`)} />)}
      <View style={{ height: 10 }} />
    </Screen>
  );
}
