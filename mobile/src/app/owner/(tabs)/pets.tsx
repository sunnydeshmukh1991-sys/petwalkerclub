import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { View } from 'react-native';
import { Avatar, Button, Card, Empty, Pill, PopIn, Row, Screen, T } from '../../../components/ui';
import { ageLabel, api, Pet } from '../../../lib/api';
import { C } from '../../../lib/theme';

export default function Pets() {
  const [pets, setPets] = useState<Pet[] | null>(null);
  const [busy, setBusy] = useState(false);
  const load = async () => { setBusy(true); try { setPets((await api<{ data: Pet[] }>('/owner/pets')).data); } catch {} setBusy(false); };
  useFocusEffect(useCallback(() => { load(); }, []));
  return (
    <Screen refreshing={busy} onRefresh={load}>
      <Row style={{ justifyContent: 'space-between' }}><T h={1}>My pets 🐶</T><Button title="＋ Add" small onPress={() => router.push('/owner/pet')} /></Row>
      {pets?.length === 0 ? <Empty emoji="🐕" title="No pets yet" text="Add your first buddy so walkers know who they're meeting." /> : null}
      {pets?.map((p, i) => (
        <PopIn key={p.id} delay={i * 60}>
          <Card>
            <Row>
              <Avatar uri={p.photo} text={p.emoji} bg={C.sun} size={70} />
              <View style={{ flex: 1, gap: 2 }}>
                <T h={2}>{p.name}</T>
                <T muted>{p.type}{p.breed ? ' · ' + p.breed : ''}</T>
                <Row style={{ gap: 6 }}><Pill label={p.size} />{ageLabel(p) ? <Pill label={`🎂 ${ageLabel(p)}`} /> : null}{p.has_vaccine_certificate ? <Pill label="💉 Vaccinated" color={C.mint} text={C.white} /> : <Pill label="⚠️ Upload vaccine cert" color={C.coral} text={C.white} />}</Row>
              </View>
            </Row>
            <Row style={{ marginTop: 12 }}>
              <Button title="Book walk" small style={{ flex: 1 }} onPress={() => router.push({ pathname: '/owner/book', params: { pet: String(p.id) } })} />
              <Button title="Edit" small kind="white" onPress={() => router.push({ pathname: '/owner/pet', params: { id: String(p.id) } })} />
            </Row>
          </Card>
        </PopIn>
      ))}
    </Screen>
  );
}
