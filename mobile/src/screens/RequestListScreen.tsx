import { useCallback, useEffect, useMemo, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';

import { api, apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { Card, Loading, Notice, PrimaryButton, sharedStyles } from '../components/ui';
import { translate, type TranslationKey } from '../i18n';
import { colors } from '../theme';
import type { HelpRequest } from '../types';

const statusKeys: Record<HelpRequest['status'], TranslationKey> = {
  open: 'statusOpen',
  matched: 'statusMatched',
  completed: 'statusCompleted',
  closed: 'statusClosed',
};

export function RequestListScreen({ onSelect }: { onSelect(request: HelpRequest): void }) {
  const { locale } = useAuth();
  const [requests, setRequests] = useState<HelpRequest[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState('');
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);

  const load = useCallback(async (refresh = false) => {
    refresh ? setRefreshing(true) : setLoading(true);
    setError('');
    try {
      const response = await api.listHelpRequests();
      setRequests(response.data);
    } catch (loadError) {
      setError(apiErrorMessage(loadError, t('error')));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [t]);

  useEffect(() => {
    void load();
  }, [load]);

  return (
    <FlatList
      style={styles.list}
      contentContainerStyle={styles.content}
      data={requests}
      keyExtractor={(item) => String(item.id)}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => void load(true)} tintColor={colors.primary} />}
      ListHeaderComponent={(
        <View style={styles.header}>
          <Text style={sharedStyles.heading}>{t('requests')}</Text>
          {error ? <Notice message={error} error /> : null}
          {error ? <PrimaryButton label={t('retry')} tone="secondary" onPress={() => void load()} /> : null}
        </View>
      )}
      ListEmptyComponent={loading
        ? <Loading label={t('loading')} />
        : !error ? <Text style={sharedStyles.muted}>{t('emptyRequests')}</Text> : null}
      renderItem={({ item }) => (
        <Pressable onPress={() => onSelect(item)} style={({ pressed }) => pressed && styles.pressed}>
          <Card>
            <View style={styles.cardHeader}>
              <Text style={styles.title}>{item.title}</Text>
              <Text style={styles.status}>{t(statusKeys[item.status])}</Text>
            </View>
            <Text numberOfLines={2} style={sharedStyles.body}>{item.description}</Text>
            <Text style={sharedStyles.muted}>{item.location} · {item.language}</Text>
            <Text style={styles.reward}>¥{item.reward.toLocaleString()}</Text>
          </Card>
        </Pressable>
      )}
      ItemSeparatorComponent={() => <View style={styles.separator} />}
    />
  );
}

const styles = StyleSheet.create({
  list: { backgroundColor: colors.background, flex: 1 },
  content: { flexGrow: 1, padding: 20, paddingBottom: 36 },
  header: { gap: 10, marginBottom: 16 },
  cardHeader: { alignItems: 'flex-start', flexDirection: 'row', gap: 8, justifyContent: 'space-between' },
  title: { color: colors.text, flex: 1, fontSize: 18, fontWeight: '800' },
  status: { backgroundColor: colors.overlay, borderRadius: 999, color: colors.primaryDark, fontSize: 12, fontWeight: '800', overflow: 'hidden', paddingHorizontal: 9, paddingVertical: 5 },
  reward: { color: colors.primary, fontSize: 17, fontWeight: '900' },
  separator: { height: 12 },
  pressed: { opacity: 0.62 },
});
