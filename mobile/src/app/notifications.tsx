import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { Card, Empty, Row, Screen, T } from '../components/ui';
import { api } from '../lib/api';

type N = { id: number; title: string; body: string; read_at: string | null; created_at: string };

export default function Notifications() {
  const [items, setItems] = useState<N[] | null>(null);
  const [busy, setBusy] = useState(false);
  const load = async () => { setBusy(true); try { setItems((await api<{ data: N[] }>('/notifications')).data); } catch {} setBusy(false); };
  useEffect(() => { load(); }, []);
  return (
    <Screen edges={['bottom']} refreshing={busy} onRefresh={load}>
      {items && items.length === 0 ? <Empty emoji="📭" title="All quiet here" text="Booking updates will show up here." /> : null}
      {items?.map((n) => (
        <Card flat key={n.id} style={{ backgroundColor: n.read_at ? '#fff' : '#fff3c2' }}>
          <Row style={{ alignItems: 'flex-start' }}>
            <T style={{ fontSize: 22 }}>{n.read_at ? '📩' : '📬'}</T>
            <View style={{ flex: 1 }}><T h={3}>{n.title}</T><T muted>{n.body}</T><T muted style={{ fontSize: 12, marginTop: 4 }}>{new Date(n.created_at).toLocaleString('en-IN')}</T></View>
          </Row>
        </Card>
      ))}
    </Screen>
  );
}
