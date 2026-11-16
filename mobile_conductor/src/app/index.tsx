import { Redirect } from 'expo-router';
import { useAuth } from '../auth/AuthContext';
import { LoadingView } from '../components/ui';

export default function Index() {
  const { user, loading } = useAuth();
  if (loading) return <LoadingView />;
  return <Redirect href={user ? '/programaciones' : '/login'} />;
}
