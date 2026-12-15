import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { Alert, KeyboardAvoidingView, Platform, Pressable, Text, TextInput, View } from 'react-native';
import { Button, Floaty, Input, Pill, Screen, T, s } from '../components/ui';
import { api, User } from '../lib/api';
import { useAuth } from '../lib/auth';
import { C, F } from '../lib/theme';

export default function Login() {
  const { role = 'owner' } = useLocalSearchParams<{ role: 'owner' | 'walker' }>();
  const { signIn, config } = useAuth();
  const [step, setStep] = useState<1 | 2>(1);
  const [phone, setPhone] = useState('');
  const [otp, setOtp] = useState('');
  const [name, setName] = useState('');
  const [isNew, setIsNew] = useState(false);
  const [busy, setBusy] = useState(false);
  const [timer, setTimer] = useState(0);
  const otpRef = useRef<any>(null);

  useEffect(() => {
    if (timer <= 0) return;
    const t = setTimeout(() => setTimer(timer - 1), 1000);
    return () => clearTimeout(t);
  }, [timer]);

  const send = async () => {
    const p = phone.replace(/\D/g, '').slice(-10);
    if (!/^[6-9]\d{9}$/.test(p)) return Alert.alert('Oops', 'Enter a valid 10-digit mobile number.');
    setBusy(true);
    try {
      const r = await api('/auth/otp', { method: 'POST', body: { phone: p, role } });
      setPhone(p); setIsNew(r.is_new); setStep(2); setOtp(''); setTimer(30);
      setTimeout(() => otpRef.current?.focus(), 300);
    } catch (e: any) { Alert.alert('Could not send OTP', e.message); }
    setBusy(false);
  };

  const verify = async (code = otp) => {
    if (code.length < 6 || busy) return;
    if (isNew && name.trim().length < 2) return Alert.alert('Almost', 'Tell us your name 🙂');
    setBusy(true);
    try {
      const r = await api<{ token: string; user: User; kyc_status: string | null }>('/auth/verify', { method: 'POST', body: { phone, otp: code, role, name, device: Platform.OS } });
      await signIn(r.token, r.user, r.kyc_status);
      router.replace('/');
    } catch (e: any) { Alert.alert('Hmm', e.message); setBusy(false); }
  };

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Screen edges={['bottom']}>
        <View style={{ alignItems: 'center' }}><Floaty><Text style={{ fontSize: 80 }}>{role === 'walker' ? '🦮' : '🐶'}</Text></Floaty></View>
        <Pill label={role === 'walker' ? 'Walker login' : 'Pet parent login'} color={C.ink} text={C.sun} />
        {step === 1 ? (
          <View style={{ gap: 14 }}>
            <T h={1}>Hey there 👋</T>
            <T muted>Enter your mobile number. We'll text you a 6-digit code.</T>
            <View style={{ flexDirection: 'row', gap: 8 }}>
              <View style={[s.input, { justifyContent: 'center' }]}><T bold>+91</T></View>
              <TextInput value={phone} onChangeText={setPhone} keyboardType="phone-pad" maxLength={10} placeholder="98765 43210" placeholderTextColor="#8a85a3" autoFocus
                style={[s.input, { flex: 1, fontSize: 20, letterSpacing: 2 }]} onSubmitEditing={send} textContentType="telephoneNumber" autoComplete="tel" />
            </View>
            <Button title="Send OTP →" onPress={send} loading={busy} />
          </View>
        ) : (
          <View style={{ gap: 14 }}>
            <Pressable onPress={() => setStep(1)}><T muted style={{ textDecorationLine: 'underline' }}>← Change number</T></Pressable>
            <T h={1}>Enter code 🔐</T>
            <T muted>Sent to +91 {phone}</T>
            {config?.otp_test_mode ? <Pill label="Test mode: use 123456" status="pending" /> : null}
            <Pressable onPress={() => otpRef.current?.focus()} style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
              {[0, 1, 2, 3, 4, 5].map((i) => (
                <View key={i} style={[s.input, { width: 48, height: 58, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 0 }, otp.length === i && { borderColor: C.coral }]}>
                  <Text style={{ fontFamily: F.display, fontSize: 26, color: C.ink }}>{otp[i] ?? ''}</Text>
                </View>
              ))}
            </Pressable>
            <TextInput ref={otpRef} value={otp} maxLength={6} keyboardType="number-pad" textContentType="oneTimeCode" autoComplete="sms-otp"
              onChangeText={(v) => { const d = v.replace(/\D/g, ''); setOtp(d); if (d.length === 6 && !isNew) verify(d); }}
              style={{ position: 'absolute', opacity: 0, height: 1, width: 1 }} />
            {isNew ? <Input label="Your name" value={name} onChangeText={setName} placeholder={role === 'walker' ? 'Full name as on ID' : 'e.g. Priya Sharma'} maxLength={80} /> : null}
            <Button title="Verify & continue" onPress={() => verify()} loading={busy} disabled={otp.length < 6} />
            {timer > 0 ? <T muted style={{ textAlign: 'center' }}>Resend in {timer}s</T> : <Pressable onPress={send}><T bold style={{ textAlign: 'center', textDecorationLine: 'underline' }}>Resend OTP</T></Pressable>}
          </View>
        )}
      </Screen>
    </KeyboardAvoidingView>
  );
}
