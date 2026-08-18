import { useMemo, useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { API_BASE_URL } from '../config';
import { Card, Notice, PrimaryButton, Screen, sharedStyles } from '../components/ui';
import { localeLabels, translate, type TranslationKey } from '../i18n';
import { colors } from '../theme';
import type { LocaleCode } from '../types';

const locales = Object.keys(localeLabels) as LocaleCode[];

export function ProfileScreen() {
  const { user, locale, logout, changeLocale } = useAuth();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);

  async function signOut() {
    setBusy(true);
    setError('');
    try {
      await logout();
    } catch (logoutError) {
      setError(apiErrorMessage(logoutError, t('error')));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Screen>
      <Text style={sharedStyles.heading}>{t('account')}</Text>
      <Card>
        <Text style={sharedStyles.muted}>{t('signedInAs')}</Text>
        <Text style={sharedStyles.subheading}>{user?.name}</Text>
        <Text style={sharedStyles.body}>@{user?.uid}</Text>
        <Text style={sharedStyles.muted}>{user?.email}</Text>
      </Card>

      <View style={sharedStyles.section}>
        <Text style={sharedStyles.subheading}>{t('locale')}</Text>
        <View style={styles.localeRow}>
          {locales.map((option) => (
            <Pressable
              key={option}
              onPress={() => void changeLocale(option)}
              style={[styles.localeChip, option === locale && styles.localeChipActive]}
            >
              <Text style={[styles.localeText, option === locale && styles.localeTextActive]}>{localeLabels[option]}</Text>
            </Pressable>
          ))}
        </View>
      </View>

      <Card>
        <Text style={sharedStyles.muted}>{t('apiUrl')}</Text>
        <Text selectable style={styles.apiUrl}>{API_BASE_URL}</Text>
      </Card>

      {error ? <Notice message={error} error /> : null}
      <PrimaryButton label={busy ? t('loading') : t('logout')} tone="danger" disabled={busy} onPress={() => void signOut()} />
    </Screen>
  );
}

const styles = StyleSheet.create({
  localeRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  localeChip: { backgroundColor: colors.surface, borderColor: colors.border, borderRadius: 999, borderWidth: 1, paddingHorizontal: 12, paddingVertical: 9 },
  localeChipActive: { backgroundColor: colors.primary, borderColor: colors.primary },
  localeText: { color: colors.muted, fontWeight: '700' },
  localeTextActive: { color: '#ffffff' },
  apiUrl: { color: colors.text, fontSize: 13 },
});
