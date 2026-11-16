import { Redirect } from 'expo-router';
import { useAuth } from '../auth/AuthContext';
import { LoadingView } from '../components/ui';

/** Sin sesión → ingreso. Sin zona elegida → Seleccionar zona. Si no → Mis programaciones. */
export default function Index() {
  const { user, loading } = useAuth();
  if (loading) return <LoadingView />;
  if (!user) return <Redirect href="/login" />;
  if (!user.zone) return <Redirect href={{ pathname: '/zona', params: { first: '1' } }} />;
  return <Redirect href="/inicio" />;
}
