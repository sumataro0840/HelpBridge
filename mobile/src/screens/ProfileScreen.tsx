import { useEffect, useMemo, useState } from 'react';
import * as ImagePicker from 'expo-image-picker';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';

import { api, apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { API_BASE_URL } from '../config';
import { Card, Field, Loading, Notice, PrimaryButton, Screen, sharedStyles } from '../components/ui';
import { localeLabels, translate, type TranslationKey } from '../i18n';
import { colors } from '../theme';
import type { LocaleCode, ProfileOptions, User, UserSummary } from '../types';

const locales = Object.keys(localeLabels) as LocaleCode[];
const socialServices = ['x', 'instagram', 'facebook', 'linkedin'] as const;

interface ProfileForm {
  name: string;
  uid: string;
  email: string;
  bio: string;
  residence: string;
  languages: string[];
  social: Record<string, string>;
}

export function ProfileScreen() {
  const { locale, logout, changeLocale, refreshUser } = useAuth();
  const [profile, setProfile] = useState<User | null>(null);
  const [options, setOptions] = useState<ProfileOptions | null>(null);
  const [form, setForm] = useState<ProfileForm | null>(null);
  const [avatar, setAvatar] = useState<ImagePicker.ImagePickerAsset | null>(null);
  const [header, setHeader] = useState<ImagePicker.ImagePickerAsset | null>(null);
  const [blockedUsers, setBlockedUsers] = useState<UserSummary[]>([]);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [saved, setSaved] = useState(false);
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);

  useEffect(() => {
    let active = true;
    Promise.all([api.getCurrentProfile(), api.listBlockedUsers()])
      .then(([response, blocked]) => {
        if (!active) return;
        setProfile(response.data);
        setOptions(response.options);
        setBlockedUsers(blocked.data);
        setForm({
          name: response.data.name,
          uid: response.data.uid,
          email: response.data.email,
          bio: response.data.bio ?? '',
          residence: response.data.residence_prefecture ?? '',
          languages: response.data.languages,
          social: response.data.social_links ?? {},
        });
      })
      .catch((caught) => { if (active) setError(apiErrorMessage(caught, t('error'))); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [t]);

  async function pickImage(kind: 'avatar' | 'header') {
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: kind === 'avatar' ? [1, 1] : [3, 1],
      quality: 0.85,
    });
    if (!result.canceled) {
      if (kind === 'avatar') setAvatar(result.assets[0]);
      else setHeader(result.assets[0]);
      setSaved(false);
    }
  }

  function setField<K extends keyof ProfileForm>(key: K, value: ProfileForm[K]) {
    setForm((current) => current ? { ...current, [key]: value } : current);
    setSaved(false);
  }

  function toggleLanguage(language: string) {
    if (!form) return;
    setField('languages', form.languages.includes(language)
      ? form.languages.filter((item) => item !== language)
      : [...form.languages, language]);
  }

  async function save() {
    if (!form) return;
    setBusy(true);
    setError('');
    setSaved(false);
    const data = new FormData();
    data.append('name', form.name);
    data.append('uid', form.uid);
    data.append('email', form.email);
    data.append('preferred_locale', locale);
    data.append('residence_prefecture', form.residence);
    data.append('bio', form.bio);
    form.languages.forEach((language) => data.append('languages[]', language));
    socialServices.forEach((service) => data.append(`social_links[${service}]`, form.social[service] ?? ''));
    if (avatar) data.append('avatar', uploadPart(avatar, 'avatar'));
    if (header) data.append('header', uploadPart(header, 'header'));

    try {
      const response = await api.updateCurrentProfile(data);
      setProfile(response.data);
      setOptions(response.options);
      setAvatar(null);
      setHeader(null);
      await refreshUser();
      setSaved(true);
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setBusy(false);
    }
  }

  async function signOut() {
    setBusy(true);
    try { await logout(); } catch (caught) { setError(apiErrorMessage(caught, t('error'))); } finally { setBusy(false); }
  }

  async function unblock(uid: string) {
    setBusy(true);
    setError('');
    try {
      await api.unblockUser(uid);
      setBlockedUsers((users) => users.filter((blocked) => blocked.uid !== uid));
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setBusy(false);
    }
  }

  if (loading || !form || !options) return <Loading label={t('loading')} />;

  return (
    <Screen>
      <Text style={sharedStyles.heading}>{t('editProfile')}</Text>
      <View style={styles.hero}>
        {header?.uri || profile?.header_url ? <Image source={{ uri: header?.uri ?? profile?.header_url ?? '' }} style={styles.header} /> : <View style={[styles.header, styles.headerFallback]} />}
        {avatar?.uri || profile?.avatar_url
          ? <Image source={{ uri: avatar?.uri ?? profile?.avatar_url ?? '' }} style={styles.avatar} />
          : <View style={[styles.avatar, styles.avatarFallback]}><Text style={styles.initial}>{form.name.slice(0, 1)}</Text></View>}
      </View>
      <View style={styles.imageButtons}>
        <PrimaryButton tone="secondary" label={`${t('avatar')}: ${t('chooseImage')}`} onPress={() => void pickImage('avatar')} />
        <PrimaryButton tone="secondary" label={`${t('header')}: ${t('chooseImage')}`} onPress={() => void pickImage('header')} />
      </View>
      <Field label={t('name')} value={form.name} maxLength={255} onChangeText={(value) => setField('name', value)} />
      <Field label={t('uid')} value={form.uid} autoCapitalize="none" maxLength={40} onChangeText={(value) => setField('uid', value)} />
      <Field label={t('email')} value={form.email} autoCapitalize="none" keyboardType="email-address" onChangeText={(value) => setField('email', value)} />
      <Field label={t('bio')} value={form.bio} multiline maxLength={3000} onChangeText={(value) => setField('bio', value)} />
      <Field label={t('residence')} value={form.residence} onChangeText={(value) => setField('residence', value)} />
      <Card>
        <Text style={sharedStyles.subheading}>{t('supportedLanguages')}</Text>
        <View style={styles.chips}>{options.languages.map((language) => <Chip key={language} label={language} selected={form.languages.includes(language)} onPress={() => toggleLanguage(language)} />)}</View>
      </Card>
      <Card>
        <Text style={sharedStyles.subheading}>{t('socialLinks')}</Text>
        {socialServices.map((service) => <Field key={service} label={service === 'x' ? 'X' : service[0].toUpperCase() + service.slice(1)} value={form.social[service] ?? ''} autoCapitalize="none" keyboardType="url" onChangeText={(value) => setField('social', { ...form.social, [service]: value })} />)}
      </Card>
      <View style={sharedStyles.section}>
        <Text style={sharedStyles.subheading}>{t('locale')}</Text>
        <View style={styles.chips}>{locales.map((option) => <Chip key={option} label={localeLabels[option]} selected={option === locale} onPress={() => void changeLocale(option)} />)}</View>
      </View>
      <Card>
        <Text style={sharedStyles.subheading}>{t('blockedUsers')}</Text>
        {blockedUsers.map((blocked) => (
          <View key={blocked.id} style={styles.blockedRow}>
            <View style={styles.blockedText}><Text style={sharedStyles.body}>{blocked.name}</Text><Text style={sharedStyles.muted}>@{blocked.uid}</Text></View>
            <PrimaryButton disabled={busy} tone="secondary" label={t('unblock')} onPress={() => void unblock(blocked.uid)} />
          </View>
        ))}
        {blockedUsers.length === 0 ? <Text style={sharedStyles.muted}>{t('noProfiles')}</Text> : null}
      </Card>
      {saved ? <Notice message={t('saved')} /> : null}
      {error ? <Notice message={error} error /> : null}
      <PrimaryButton disabled={busy} label={busy ? t('loading') : t('save')} onPress={() => void save()} />
      <Card><Text style={sharedStyles.muted}>{t('apiUrl')}</Text><Text selectable style={styles.apiUrl}>{API_BASE_URL}</Text></Card>
      <PrimaryButton label={busy ? t('loading') : t('logout')} tone="danger" disabled={busy} onPress={() => void signOut()} />
    </Screen>
  );
}

function uploadPart(asset: ImagePicker.ImagePickerAsset, prefix: string): Blob {
  return { uri: asset.uri, name: asset.fileName ?? `${prefix}.jpg`, type: asset.mimeType ?? 'image/jpeg' } as unknown as Blob;
}

function Chip({ label, selected, onPress }: { label: string; selected: boolean; onPress(): void }) {
  return <Pressable onPress={onPress} style={[styles.chip, selected && styles.chipSelected]}><Text style={[styles.chipText, selected && styles.chipTextSelected]}>{label}</Text></Pressable>;
}

const styles = StyleSheet.create({
  hero: { height: 180, marginBottom: 34 }, header: { backgroundColor: colors.overlay, borderRadius: 16, height: 145, width: '100%' }, headerFallback: { backgroundColor: colors.primary },
  avatar: { borderColor: colors.surface, borderRadius: 48, borderWidth: 4, bottom: -32, height: 96, left: 18, position: 'absolute', width: 96 }, avatarFallback: { alignItems: 'center', backgroundColor: colors.overlay, justifyContent: 'center' }, initial: { color: colors.primaryDark, fontSize: 34, fontWeight: '800' },
  imageButtons: { gap: 8 }, chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 }, chip: { backgroundColor: colors.surface, borderColor: colors.border, borderRadius: 999, borderWidth: 1, paddingHorizontal: 12, paddingVertical: 9 }, chipSelected: { backgroundColor: colors.primary, borderColor: colors.primary }, chipText: { color: colors.muted, fontWeight: '700' }, chipTextSelected: { color: '#fff' }, apiUrl: { color: colors.text, fontSize: 13 }, blockedRow: { alignItems: 'center', flexDirection: 'row', gap: 8 }, blockedText: { flex: 1 },
});
