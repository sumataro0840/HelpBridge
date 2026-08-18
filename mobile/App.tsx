import { useMemo, useState } from 'react';
import { StatusBar } from 'expo-status-bar';
import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';

import { AuthProvider, useAuth } from './src/auth/AuthContext';
import { translate, type TranslationKey } from './src/i18n';
import { AuthScreen } from './src/screens/AuthScreen';
import { CreateRequestScreen } from './src/screens/CreateRequestScreen';
import { ProfileScreen } from './src/screens/ProfileScreen';
import { ProfilesScreen } from './src/screens/ProfilesScreen';
import { RequestDetailScreen } from './src/screens/RequestDetailScreen';
import { RequestListScreen } from './src/screens/RequestListScreen';
import { colors } from './src/theme';
import type { HelpRequest } from './src/types';

export default function App() {
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="dark" />
        <SafeAreaView style={styles.safeArea} edges={['top', 'left', 'right']}>
          <Root />
        </SafeAreaView>
      </AuthProvider>
    </SafeAreaProvider>
  );
}

type Tab = 'requests' | 'create' | 'profiles' | 'account';

function Root() {
  const { initializing, user, locale } = useAuth();
  const [tab, setTab] = useState<Tab>('requests');
  const [selectedRequestId, setSelectedRequestId] = useState<number | null>(null);
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);

  if (initializing) {
    return <View style={styles.loading}><ActivityIndicator size="large" color={colors.primary} /><Text style={styles.loadingText}>{t('loading')}</Text></View>;
  }

  if (!user) {
    return <AuthScreen />;
  }

  if (selectedRequestId !== null) {
    return <RequestDetailScreen requestId={selectedRequestId} onBack={() => setSelectedRequestId(null)} />;
  }

  return (
    <View style={styles.shell}>
      <View style={styles.content}>
        {tab === 'requests' ? <RequestListScreen onSelect={(request) => setSelectedRequestId(request.id)} /> : null}
        {tab === 'create' ? <CreateRequestScreen onCreated={(request: HelpRequest) => setSelectedRequestId(request.id)} /> : null}
        {tab === 'profiles' ? <ProfilesScreen /> : null}
        {tab === 'account' ? <ProfileScreen /> : null}
      </View>
      <View style={styles.tabs}>
        <TabButton active={tab === 'requests'} label={t('requests')} onPress={() => setTab('requests')} />
        <TabButton active={tab === 'create'} label={t('create')} onPress={() => setTab('create')} />
        <TabButton active={tab === 'profiles'} label={t('profiles')} onPress={() => setTab('profiles')} />
        <TabButton active={tab === 'account'} label={t('account')} onPress={() => setTab('account')} />
      </View>
    </View>
  );
}

function TabButton({ active, label, onPress }: { active: boolean; label: string; onPress(): void }) {
  return (
    <Pressable onPress={onPress} style={({ pressed }) => [styles.tab, active && styles.activeTab, pressed && styles.pressedTab]}>
      <Text style={[styles.tabText, active && styles.activeTabText]}>{label}</Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safeArea: { backgroundColor: colors.background, flex: 1 },
  shell: { flex: 1 },
  content: { flex: 1 },
  loading: { alignItems: 'center', backgroundColor: colors.background, flex: 1, gap: 14, justifyContent: 'center' },
  loadingText: { color: colors.muted, fontSize: 16 },
  tabs: { backgroundColor: colors.surface, borderTopColor: colors.border, borderTopWidth: 1, flexDirection: 'row', paddingBottom: 8, paddingHorizontal: 8, paddingTop: 8 },
  tab: { alignItems: 'center', borderRadius: 12, flex: 1, paddingHorizontal: 8, paddingVertical: 11 },
  activeTab: { backgroundColor: colors.overlay },
  pressedTab: { opacity: 0.55 },
  tabText: { color: colors.muted, fontSize: 14, fontWeight: '700' },
  activeTabText: { color: colors.primaryDark },
});
