import { useMemo, useState } from 'react';
import { Text } from 'react-native';

import { api, apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { Field, Notice, PrimaryButton, Screen, sharedStyles } from '../components/ui';
import { translate, type TranslationKey } from '../i18n';
import type { HelpRequest } from '../types';

function tomorrowAtNoon(): string {
  const value = new Date(Date.now() + 24 * 60 * 60 * 1000);
  value.setHours(12, 0, 0, 0);
  return value.toISOString().slice(0, 16).replace('T', ' ');
}

export function CreateRequestScreen({ onCreated }: { onCreated(request: HelpRequest): void }) {
  const { locale } = useAuth();
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [location, setLocation] = useState('');
  const [preferredDatetime, setPreferredDatetime] = useState(tomorrowAtNoon);
  const [reward, setReward] = useState('0');
  const [language, setLanguage] = useState('日本語');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);

  async function submit() {
    setBusy(true);
    setError('');
    try {
      const request = await api.createHelpRequest({
        title: title.trim(),
        description: description.trim(),
        location: location.trim(),
        preferred_datetime: preferredDatetime.trim(),
        reward: Number.parseInt(reward, 10),
        language: language.trim(),
      });
      setTitle('');
      setDescription('');
      setLocation('');
      setPreferredDatetime(tomorrowAtNoon());
      setReward('0');
      onCreated(request);
    } catch (submitError) {
      setError(apiErrorMessage(submitError, t('error')));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Screen>
      <Text style={sharedStyles.heading}>{t('create')}</Text>
      <Field label={t('title')} value={title} onChangeText={setTitle} />
      <Field label={t('description')} value={description} onChangeText={setDescription} multiline />
      <Field label={t('location')} value={location} onChangeText={setLocation} />
      <Field label={t('preferredDatetime')} value={preferredDatetime} onChangeText={setPreferredDatetime} autoCapitalize="none" />
      <Field label={t('reward')} value={reward} onChangeText={setReward} inputMode="numeric" keyboardType="number-pad" />
      <Field label={t('language')} value={language} onChangeText={setLanguage} />
      {error ? <Notice message={error} error /> : null}
      <PrimaryButton label={busy ? t('loading') : t('publish')} onPress={() => void submit()} disabled={busy} />
    </Screen>
  );
}
