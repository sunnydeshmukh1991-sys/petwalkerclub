import * as ImagePicker from 'expo-image-picker';
import { router } from 'expo-router';
import { useState } from 'react';
import { Alert, Linking, Pressable, View } from 'react-native';
import { Avatar, Button, Card, Input, Row, Screen, T } from '../../../components/ui';
import { api, fileField } from '../../../lib/api';
import { useAuth } from '../../../lib/auth';
import { API_URL } from '../../../lib/api';

export default function Profile() {
  const { user, refresh, signOut, config } = useAuth();
  const [name, setName] = useState(user?.raw_name ?? '');
  const [email, setEmail] = useState(user?.email ?? '');
  const [photo, setPhoto] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const pick = async () => {
    const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1, 1], quality: 0.7 });
    if (!r.canceled) setPhoto(r.assets[0].uri);
  };
  const save = async () => {
    setBusy(true);
    try {
      const f = new FormData();
      f.append('name', name);
      if (email) f.append('email', email);
      if (photo) f.append('avatar', fileField(photo, 'avatar.jpg'));
      await api('/me', { method: 'POST', form: f });
      await refresh();
      Alert.alert('Saved ✨');
    } catch (e: any) { Alert.alert('Oops', e.message); }
    setBusy(false);
  };
  return (
    <Screen>
      <T h={1}>Profile 🙂</T>
      <Card style={{ gap: 14 }}>
        <Row>
          <Pressable onPress={pick}><Avatar uri={photo ?? user?.avatar} text={user?.initials} size={76} /></Pressable>
          <View><T h={3}>+91 {user?.phone}</T><T muted>Tap the photo to change</T></View>
        </Row>
        <Input label="Name" value={name} onChangeText={setName} maxLength={80} />
        <Input label="Email (for receipts)" value={email ?? ''} onChangeText={setEmail} keyboardType="email-address" autoCapitalize="none" />
        <Button title="Save" onPress={save} loading={busy} />
      </Card>
      <Card flat style={{ gap: 10 }}>
        <Button title="Notifications" icon="🔔" kind="white" onPress={() => router.push('/notifications')} />
        {config?.support_phone ? <Button title="Call support" icon="📞" kind="white" onPress={() => Linking.openURL(`tel:${config.support_phone}`)} /> : null}
        <Button title="Terms & refund policy" icon="📄" kind="white" onPress={() => Linking.openURL(`${API_URL}/refunds`)} />
        <Button title="Log out" kind="ink" onPress={async () => { await signOut(); router.replace('/welcome'); }} />
      </Card>
    </Screen>
  );
}
