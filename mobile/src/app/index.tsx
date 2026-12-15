import { Redirect } from 'expo-router';
import { useAuth } from '../lib/auth';

export default function Index() {
  const { user, kyc } = useAuth();
  if (!user) return <Redirect href="/welcome" />;
  if (user.role === 'walker') return <Redirect href={kyc === 'approved' ? '/walker' : '/walker/profile'} />;
  return <Redirect href="/owner" />;
}
