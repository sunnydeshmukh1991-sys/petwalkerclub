import * as ImagePicker from 'expo-image-picker';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Alert, Pressable, View } from 'react-native';
import { Avatar, Button, Chip, Input, Screen, T } from '../../components/ui';
import { api, fileField, Pet } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { C } from '../../lib/theme';

export default function PetForm() {
  const { id } = useLocalSearchParams<{ id?: string }>();
  const { config } = useAuth();
  const [p, setP] = useState<Partial<Pet>>({ size: 'medium' });
  const [photo, setPhoto] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (id) api<{ data: Pet[] }>('/owner/pets').then((r) => { const x = r.data.find((q) => String(q.id) === id); if (x) setP(x); }).catch(() => {});
  }, [id]);

  const pick = async () => {
    const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1, 1], quality: 0.7 });
    if (!r.canceled) setPhoto(r.assets[0].uri);
  };
  const save = async () => {
    if (!p.name?.trim() || !p.pet_type_id) return Alert.alert('Almost', 'Add a name and pet type.');
    setBusy(true);
    try {
      const f = new FormData();
      f.append('name', p.name); f.append('pet_type_id', String(p.pet_type_id)); f.append('size', p.size ?? 'medium');
      if (p.breed) f.append('breed', p.breed);
      if (p.age != null && String(p.age) !== '') f.append('age', String(p.age));
      if (p.notes) f.append('notes', p.notes);
      if (photo) f.append('photo', fileField(photo, 'pet.jpg'));
      await api(id ? `/owner/pets/${id}` : '/owner/pets', { method: 'POST', form: f });
      router.back();
    } catch (e: any) { Alert.alert('Oops', e.message); }
    setBusy(false);
  };
  const remove = () => Alert.alert('Remove pet?', `Remove ${p.name}?`, [{ text: 'Cancel' }, { text: 'Remove', style: 'destructive', onPress: async () => {
    try { await api(`/owner/pets/${id}`, { method: 'DELETE' }); router.back(); } catch (e: any) { Alert.alert('Oops', e.message); }
  } }]);

  return (
    <Screen edges={['bottom']}>
      <View style={{ alignItems: 'center' }}><Pressable onPress={pick}><Avatar uri={photo ?? p.photo} text="📷" bg={C.sun} size={110} /></Pressable><T muted style={{ marginTop: 6 }}>Tap to add a photo</T></View>
      <Input label="Name" value={p.name ?? ''} onChangeText={(v) => setP({ ...p, name: v })} placeholder="Bruno" maxLength={50} />
      <T h={3}>Pet type</T>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>{config?.pet_types.map((t) => <Chip key={t.id} label={`${t.emoji} ${t.name}`} on={p.pet_type_id === t.id} onPress={() => setP({ ...p, pet_type_id: t.id })} />)}</View>
      <T h={3}>Size</T>
      <View style={{ flexDirection: 'row', gap: 8 }}>{(['small', 'medium', 'large'] as const).map((s) => <Chip key={s} label={{ small: '🐁 Small', medium: '🐕 Medium', large: '🐻 Large' }[s]} on={p.size === s} onPress={() => setP({ ...p, size: s })} />)}</View>
      <Input label="Breed" value={p.breed ?? ''} onChangeText={(v) => setP({ ...p, breed: v })} placeholder="Indie, Labrador…" maxLength={60} />
      <Input label="Age (years)" value={p.age != null ? String(p.age) : ''} onChangeText={(v) => setP({ ...p, age: v === '' ? null : Number(v.replace(/\D/g, '')) })} keyboardType="number-pad" maxLength={2} />
      <Input label="Notes for walker" value={p.notes ?? ''} onChangeText={(v) => setP({ ...p, notes: v })} placeholder="Pulls on leash, scared of bikes, loves treats…" multiline maxLength={1000} />
      <Button title="Save pet" onPress={save} loading={busy} />
      {id ? <Button title="Remove pet" kind="white" small onPress={remove} /> : null}
    </Screen>
  );
}
