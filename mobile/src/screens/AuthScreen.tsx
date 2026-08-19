import { useMemo, useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { Card, Field, Notice, PrimaryButton, Screen, sharedStyles } from '../components/ui';
import { localeLabels, translate } from '../i18n';
import { colors } from '../theme';
import type { LocaleCode } from '../types';

const locales = Object.keys(localeLabels) as LocaleCode[];

export function AuthScreen() {
  const { locale, login, register, changeLocale } = useAuth();
  const [mode, setMode] = useState<'login' | 'register'>('login');
  const [name, setName] = useState('');
  const [uid, setUid] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const t = useMemo(() => (key: Parameters<typeof translate>[1]) => translate(locale, key), [locale]);

  async function submit() {
    setBusy(true);
    setError('');
    try {
      if (mode === 'login') {
        await login(email, password);
      } else {
        await register({
          name: name.trim(),
          uid: uid.trim(),
          email: email.trim(),
          password,
          password_confirmation: passwordConfirmation,
          preferred_locale: locale,
        });
      }
    } catch (submitError) {
      setError(apiErrorMessage(submitError, t('error')));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Screen>
      <View style={styles.hero}>
        <Text style={styles.brand}>{t('appName')}</Text>
        <Text style={sharedStyles.muted}>{t('tagline')}</Text>
      </View>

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

      <Card>
        <Text style={sharedStyles.heading}>{mode === 'login' ? t('login') : t('register')}</Text>
        {mode === 'register' && (
          <>
            <Field label={t('name')} value={name} onChangeText={setName} autoComplete="name" />
            <Field label={t('uid')} value={uid} onChangeText={setUid} autoCapitalize="none" autoCorrect={false} />
          </>
        )}
        <Field
          label={t('email')}
          value={email}
          onChangeText={setEmail}
          autoCapitalize="none"
          autoComplete="email"
          inputMode="email"
          keyboardType="email-address"
        />
        <Field
          label={t('password')}
          value={password}
          onChangeText={setPassword}
          autoCapitalize="none"
          autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
          secureTextEntry
        />
        {mode === 'register' && (
          <Field
            label={t('passwordConfirmation')}
            value={passwordConfirmation}
            onChangeText={setPasswordConfirmation}
            autoCapitalize="none"
            autoComplete="new-password"
            secureTextEntry
          />
        )}
        {error ? <Notice message={error} error /> : null}
        <PrimaryButton label={busy ? t('loading') : mode === 'login' ? t('login') : t('register')} onPress={() => void submit()} disabled={busy} />
        <PrimaryButton
          label={mode === 'login' ? t('noAccount') : t('hasAccount')}
          tone="secondary"
          onPress={() => {
            setError('');
            setMode(mode === 'login' ? 'register' : 'login');
          }}
          disabled={busy}
        />
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  hero: { gap: 4, marginBottom: 4, marginTop: 24 },
  brand: { color: colors.primaryDark, fontSize: 40, fontWeight: '900', letterSpacing: -1.4 },
  localeRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 7 },
  localeChip: { backgroundColor: colors.surface, borderColor: colors.border, borderRadius: 999, borderWidth: 1, paddingHorizontal: 10, paddingVertical: 7 },
  localeChipActive: { backgroundColor: colors.primary, borderColor: colors.primary },
  localeText: { color: colors.muted, fontSize: 12, fontWeight: '700' },
  localeTextActive: { color: '#ffffff' },
});
