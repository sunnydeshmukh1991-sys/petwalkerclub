import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { BookingCard } from '../../../components/BookingCard';
import { Chip, Empty, Row, Screen, T } from '../../../components/ui';
import { api, Booking } from '../../../lib/api';

export default function Jobs() {
  const [tab, setTab] = useState<'upcoming' | 'past'>('upcoming');
  const [items, setItems] = useState<Booking[] | null>(null);
  const [busy, setBusy] = useState(false);
  const load = async () => { setBusy(true); try { setItems((await api<{ data: Booking[] }>(`/walker/jobs?tab=${tab}`)).data); } catch {} setBusy(false); };
  useFocusEffect(useCallback(() => { load(); }, [tab]));
  return (
    <Screen refreshing={busy} onRefresh={load}>
      <T h={1}>My walks 📋</T>
      <Row><Chip label="Upcoming" on={tab === 'upcoming'} onPress={() => setTab('upcoming')} /><Chip label="Past" on={tab === 'past'} onPress={() => setTab('past')} /></Row>
      {items?.length === 0 ? <Empty emoji="🦴" title="Nothing here yet" /> : null}
      {items?.map((b) => <BookingCard key={b.code} b={b} walkerView onPress={() => router.push(`/walker/job/${b.code}`)} />)}
    </Screen>
  );
}
