import * as ImagePicker from 'expo-image-picker';
import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { Alert, Pressable, Text, View } from 'react-native';
import { Avatar, Button, Card, Chip, Input, Loading, Row, Screen, T } from '../../../components/ui';
import { api, fileField } from '../../../lib/api';
import { useAuth } from '../../../lib/auth';
import { C, F } from '../../../lib/theme';

type Prof = {
  user: { raw_name: string | null; email: string | null; avatar: string | null; initials: string; phone: string };
  profile: { bio: string | null; experience_years: number; gender: string | null; address: string | null; upi_id: string | null; id_type: string | null; kyc_status: string; kyc_note: string | null; dob: string | null; id_masked: string; has_id_front: boolean; has_selfie: boolean };
  area_ids: number[]; pet_type_ids: number[];
};
const ID_TYPES = [['aadhaar', 'Aadhaar'], ['pan', 'PAN'], ['driving_licence', 'Driving licence'], ['voter_id', 'Voter ID'], ['passport', 'Passport']];

export default function WalkerProfile() {
  const { config, refresh, signOut } = useAuth();
  const [d, setD] = useState<Prof | null>(null);
  const [f, setF] = useState<any>({});
  const [files, setFiles] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);

  const load = async () => {
    try {
      const r = await api<Prof>('/walker/profile');
      setD(r);
      setF({ name: r.user.raw_name ?? '', email: r.user.email ?? '', bio: r.profile.bio ?? '', experience_years: String(r.profile.experience_years ?? 0), gender: r.profile.gender ?? '', dob: r.profile.dob ?? '', address: r.profile.address ?? '', upi_id: r.profile.upi_id ?? '', areas: r.area_ids, pet_types: r.pet_type_ids, id_type: r.profile.id_type ?? 'aadhaar', id_number: '' });
    } catch (e: any) { Alert.alert('Oops', e.message); }
  };
  useFocusEffect(useCallback(() => { load(); }, []));
  if (!d) return <Loading />;

  const st = d.profile.kyc_status;
  const lockId = st === 'pending' || st === 'approved';
  const toggle = (k: 'areas' | 'pet_types', id: number) => setF({ ...f, [k]: f[k].includes(id) ? f[k].filter((x: number) => x !== id) : [...f[k], id] });
  const pick = async (key: string, camera = false) => {
    const opts: ImagePicker.ImagePickerOptions = { mediaTypes: ['images'], quality: 0.6, allowsEditing: key === 'avatar', aspect: [1, 1] };
    if (camera) {
      const p = await ImagePicker.requestCameraPermissionsAsync();
      if (!p.granted) return Alert.alert('Camera needed', 'Allow camera access to take a selfie.');
    }
    const r = camera ? await ImagePicker.launchCameraAsync({ ...opts, cameraType: ImagePicker.CameraType.front }) : await ImagePicker.launchImageLibraryAsync(opts);
    if (!r.canceled) setFiles({ ...files, [key]: r.assets[0].uri });
  };

  const save = async () => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(f.dob)) return Alert.alert('Date of birth', 'Use the format YYYY-MM-DD, e.g. 1998-04-21.');
    setBusy(true);
    try {
      const fd = new FormData();
      ['name', 'email', 'bio', 'experience_years', 'gender', 'dob', 'address', 'upi_id'].forEach((k) => { if (f[k] !== '' && f[k] != null) fd.append(k, String(f[k])); });
      f.areas.forEach((id: number) => fd.append('areas[]', String(id)));
      f.pet_types.forEach((id: number) => fd.append('pet_types[]', String(id)));
      if (!lockId) { fd.append('id_type', f.id_type); fd.append('id_number', f.id_number); }
      Object.entries(files).forEach(([k, uri]) => fd.append(k, fileField(uri, `${k}.jpg`)));
      const r = await api('/walker/profile', { method: 'POST', form: fd });
      setFiles({});
      await refresh();
      await load();
      Alert.alert(r.result === 'submitted' ? 'KYC submitted! 🙌' : 'Saved ✨', r.result === 'submitted' ? "We'll review it soon and notify you." : undefined);
    } catch (e: any) { Alert.alert('Please check', e.message); }
    setBusy(false);
  };

  const banner = {
    pending: [C.sun2, '⏳ KYC under review', "Usually done within 24 hours. We'll notify you."],
    rejected: [C.pink, 'KYC needs changes', d.profile.kyc_note ?? 'Fix the details below and submit again.'],
    approved: [C.mint, "✅ You're verified!", 'You can go online and accept walks.'],
    incomplete: ['#fff', 'Almost there! 🎉', 'Fill your profile and upload ID to get approved.'],
  }[st] ?? ['#fff', '', ''];

  return (
    <Screen>
      <T h={1}>Profile & KYC 🪪</T>
      <Card color={banner[0]}><T h={3} style={{ color: st === 'approved' ? '#fff' : C.ink }}>{banner[1]}</T><T style={{ color: st === 'approved' ? '#fff' : C.ink }}>{banner[2]}</T></Card>
      {st === 'approved' ? null : <Button title="Refresh status" kind="white" small onPress={async () => { await refresh(); await load(); }} />}

      <Card style={{ gap: 12 }}>
        <T h={2}>About you</T>
        <Row><Pressable onPress={() => pick('avatar')}><Avatar uri={files.avatar ?? d.user.avatar} text="📷" size={84} /></Pressable><T muted style={{ flex: 1 }}>A clear, friendly photo. Pet parents see this 😊</T></Row>
        <Input label="Full name (as on ID)" value={f.name} onChangeText={(v) => setF({ ...f, name: v })} maxLength={80} />
        <Input label="Email" value={f.email} onChangeText={(v) => setF({ ...f, email: v })} keyboardType="email-address" autoCapitalize="none" />
        <Input label="Date of birth (YYYY-MM-DD)" value={f.dob} onChangeText={(v) => setF({ ...f, dob: v })} placeholder="1998-04-21" keyboardType="numbers-and-punctuation" maxLength={10} />
        <T style={{ fontFamily: F.displayMed }}>Gender</T>
        <Row style={{ flexWrap: 'wrap', gap: 8 }}>{[['male', 'Male'], ['female', 'Female'], ['other', 'Other']].map(([k, l]) => <Chip key={k} label={l} on={f.gender === k} onPress={() => setF({ ...f, gender: f.gender === k ? '' : k })} />)}</Row>
        <Input label="Experience with pets (years)" value={f.experience_years} onChangeText={(v) => setF({ ...f, experience_years: v.replace(/\D/g, '') })} keyboardType="number-pad" maxLength={2} />
        <Input label="UPI ID (for payouts)" value={f.upi_id} onChangeText={(v) => setF({ ...f, upi_id: v })} autoCapitalize="none" placeholder="name@okhdfcbank" />
        <Input label="Short bio" value={f.bio} onChangeText={(v) => setF({ ...f, bio: v })} multiline maxLength={600} placeholder="I grew up with two indies and love long walks…" />
        <Input label="Home address" value={f.address} onChangeText={(v) => setF({ ...f, address: v })} multiline maxLength={500} />
      </Card>

      <Card style={{ gap: 10 }}>
        <T h={2}>Where & what you walk</T>
        <T style={{ fontFamily: F.displayMed }}>Areas you serve</T>
        <Row style={{ flexWrap: 'wrap', gap: 8 }}>{config?.areas.map((a) => <Chip key={a.id} label={`📍 ${a.name}`} on={f.areas.includes(a.id)} onPress={() => toggle('areas', a.id)} />)}</Row>
        <T style={{ fontFamily: F.displayMed }}>Pets you can handle</T>
        <Row style={{ flexWrap: 'wrap', gap: 8 }}>{config?.pet_types.map((t) => <Chip key={t.id} label={`${t.emoji} ${t.name}`} on={f.pet_types.includes(t.id)} onPress={() => toggle('pet_types', t.id)} />)}</Row>
      </Card>

      <Card style={{ gap: 10 }}>
        <T h={2}>Identity verification 🔒</T>
        {lockId ? <T muted>ID submitted: {d.profile.id_type} {d.profile.id_masked}. Contact support to change it.</T> : (
          <>
            <T muted style={{ fontSize: 13 }}>Documents are stored privately and only seen by our verification team.</T>
            <Row style={{ flexWrap: 'wrap', gap: 8 }}>{ID_TYPES.map(([k, l]) => <Chip key={k} label={l} on={f.id_type === k} onPress={() => setF({ ...f, id_type: k })} />)}</Row>
            <Input label="ID number" value={f.id_number} onChangeText={(v) => setF({ ...f, id_number: v })} autoCapitalize="characters" maxLength={30} placeholder={d.profile.id_masked !== '-' ? 'Re-enter: ' + d.profile.id_masked : ''} />
            {[['id_front', '🪪 ID front', d.profile.has_id_front, false], ['id_back', '🪪 ID back (optional)', false, false], ['selfie', '🤳 Selfie holding ID', d.profile.has_selfie, true]].map(([k, l, has, cam]) => (
              <Pressable key={k as string} onPress={() => pick(k as string, cam as boolean)} style={{ borderWidth: 3, borderStyle: 'dashed', borderColor: C.ink, borderRadius: 18, padding: 14, backgroundColor: files[k as string] ? '#e7f7ea' : '#fff' }}>
                <Text style={{ fontFamily: F.display, fontSize: 16, color: C.ink }}>{l as string}</Text>
                <T muted style={{ fontSize: 12 }}>{files[k as string] ? 'Selected ✔' : has ? 'Uploaded ✔ (tap to replace)' : cam ? 'Tap to take a selfie' : 'Tap to upload'}</T>
              </Pressable>
            ))}
          </>
        )}
      </Card>
      <Button title={st === 'incomplete' || st === 'rejected' ? 'Submit for verification 🚀' : 'Save profile'} onPress={save} loading={busy} />
      <Card flat style={{ gap: 10 }}>
        <Button title="Notifications" icon="🔔" kind="white" onPress={() => router.push('/notifications')} />
        <Button title="Log out" kind="ink" onPress={async () => { await signOut(); router.replace('/welcome'); }} />
      </Card>
    </Screen>
  );
}
