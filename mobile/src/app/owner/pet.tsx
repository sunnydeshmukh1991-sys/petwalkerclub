import * as DocumentPicker from 'expo-document-picker';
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
  const [vac, setVac] = useState<{ uri: string; name: string; type: string } | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (id) api<{ data: Pet[] }>('/owner/pets').then((r) => { const x = r.data.find((q) => String(q.id) === id); if (x) setP(x); }).catch(() => {});
  }, [id]);

  const pick = async () => {
    const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1, 1], quality: 0.7 });
    if (!r.canceled) setPhoto(r.assets[0].uri);
  };
  const takeVacPhoto = async () => {
    const perm = await ImagePicker.requestCameraPermissionsAsync();
    if (!perm.granted) return Alert.alert('Camera', 'Allow camera access to snap the certificate.');
    const r = await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.7 });
    if (!r.canceled) setVac({ uri: r.assets[0].uri, name: 'vaccine.jpg', type: 'image/jpeg' });
  };
  const pickVacFile = async () => {
    const r = await DocumentPicker.getDocumentAsync({ type: ['image/*', 'application/pdf'], copyToCacheDirectory: true });
    if (r.canceled) return;
    const a = r.assets[0];
    if (a.size && a.size > 6 * 1024 * 1024) return Alert.alert('Too big', 'Certificate must be under 6 MB.');
    const isPdf = (a.mimeType ?? '').includes('pdf') || a.name.toLowerCase().endsWith('.pdf');
    setVac({ uri: a.uri, name: a.name || (isPdf ? 'vaccine.pdf' : 'vaccine.jpg'), type: a.mimeType || (isPdf ? 'application/pdf' : 'image/jpeg') });
  };
  const chooseVac = () => Alert.alert('Vaccination certificate', 'Upload a photo or PDF of the certificate.', [
    { text: 'Take photo', onPress: takeVacPhoto },
    { text: 'Choose file / PDF', onPress: pickVacFile },
    { text: 'Cancel', style: 'cancel' },
  ]);
  const save = async () => {
    if (!p.name?.trim() || !p.pet_type_id) return Alert.alert('Almost', 'Add a name and pet type.');
    if (!vac && !p.has_vaccine_certificate) return Alert.alert('Vaccine certificate needed', 'Please upload your pet\'s vaccination certificate. It is mandatory for every pet.');
    setBusy(true);
    try {
      const f = new FormData();
      f.append('name', p.name); f.append('pet_type_id', String(p.pet_type_id)); f.append('size', p.size ?? 'medium');
      if (p.breed) f.append('breed', p.breed);
      if (p.age != null && String(p.age) !== '') f.append('age', String(p.age));
      if (p.age_months != null && String(p.age_months) !== '') f.append('age_months', String(p.age_months));
      if (p.notes) f.append('notes', p.notes);
      if (photo) f.append('photo', fileField(photo, 'pet.jpg'));
      if (vac) f.append('vaccine_certificate', vac as any);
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
      <T h={3}>Age</T>
      <View style={{ flexDirection: 'row', gap: 10 }}>
        <View style={{ flex: 1 }}><Input label="Years" value={p.age != null ? String(p.age) : ''} onChangeText={(v) => { const n = v.replace(/\D/g, ''); setP({ ...p, age: n === '' ? null : Math.min(30, Number(n)) }); }} keyboardType="number-pad" maxLength={2} placeholder="0" /></View>
        <View style={{ flex: 1 }}><Input label="Months" value={p.age_months != null ? String(p.age_months) : ''} onChangeText={(v) => { const n = v.replace(/\D/g, ''); setP({ ...p, age_months: n === '' ? null : Math.min(11, Number(n)) }); }} keyboardType="number-pad" maxLength={2} placeholder="0–11" /></View>
      </View>
      <T h={3}>Vaccination certificate *</T>
      <Pressable onPress={chooseVac} style={{ flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderWidth: 2.5, borderStyle: 'dashed', borderColor: vac || p.has_vaccine_certificate ? C.mint : C.coral, borderRadius: 18, backgroundColor: C.white }}>
        <T style={{ fontSize: 30 }}>💉</T>
        <View style={{ flex: 1 }}>
          <T bold numberOfLines={1}>{vac ? vac.name : p.has_vaccine_certificate ? 'Certificate uploaded ✅' : 'Upload photo or PDF'}</T>
          <T muted style={{ fontSize: 12 }}>{vac || p.has_vaccine_certificate ? 'Tap to replace' : 'Required for every pet · max 6 MB'}</T>
        </View>
      </Pressable>
      <Input label="Notes for walker" value={p.notes ?? ''} onChangeText={(v) => setP({ ...p, notes: v })} placeholder="Pulls on leash, scared of bikes, loves treats…" multiline maxLength={1000} />
      <Button title="Save pet" onPress={save} loading={busy} />
      {id ? <Button title="Remove pet" kind="white" small onPress={remove} /> : null}
    </Screen>
  );
}
