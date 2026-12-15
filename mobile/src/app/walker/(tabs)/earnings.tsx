import { useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { Text, View } from 'react-native';
import { Card, Empty, Pill, Row, Screen, T } from '../../../components/ui';
import { api, money } from '../../../lib/api';
import { C, F } from '../../../lib/theme';

type E = { total: number; pending: number; rows: { code: string; pet: string; date: string; hours: number; amount: number; paid_out: boolean }[] };

export default function Earnings() {
  const [e, setE] = useState<E | null>(null);
  const [busy, setBusy] = useState(false);
  const load = async () => { setBusy(true); try { setE(await api<E>('/walker/earnings')); } catch {} setBusy(false); };
  useFocusEffect(useCallback(() => { load(); }, []));
  return (
    <Screen refreshing={busy} onRefresh={load}>
      <T h={1}>Earnings 💰</T>
      <Row style={{ alignItems: 'stretch' }}>
        <View style={{ flex: 1 }}><Card color={C.mint}><Text style={{ color: '#fff', fontFamily: F.bodyBold }}>Total earned</Text><Text style={{ color: '#fff', fontFamily: F.display, fontSize: 26 }}>{money(e?.total ?? 0)}</Text></Card></View>
        <View style={{ flex: 1 }}><Card color={C.sun2}><T bold>Pending payout</T><Text style={{ fontFamily: F.display, fontSize: 26, color: C.ink }}>{money(e?.pending ?? 0)}</Text></Card></View>
      </Row>
      {e?.rows.length === 0 ? <Empty emoji="🪙" title="No earnings yet" text="Complete walks to start earning." /> : null}
      {e?.rows.map((r) => (
        <Card flat key={r.code}>
          <Row>
            <View style={{ flex: 1 }}><T h={3}>{r.pet}</T><T muted style={{ fontSize: 13 }}>{r.date} · {r.hours}h · #{r.code}</T></View>
            <View style={{ alignItems: 'flex-end', gap: 4 }}><T h={3}>{money(r.amount)}</T><Pill label={r.paid_out ? 'Paid' : 'Pending'} status={r.paid_out ? 'completed' : 'pending'} /></View>
          </Row>
        </Card>
      ))}
    </Screen>
  );
}
