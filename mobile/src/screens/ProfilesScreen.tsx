import { useCallback, useEffect, useMemo, useState } from 'react';
import { Alert, Image, Linking, Pressable, StyleSheet, Text, View } from 'react-native';

import { api, apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { Card, Field, Loading, Notice, PrimaryButton, Screen, sharedStyles } from '../components/ui';
import { translate, type TranslationKey } from '../i18n';
import { colors } from '../theme';
import type { PublicProfile, ReportReason, UserSummary } from '../types';

const reportReasons: Array<{ value: ReportReason; label: TranslationKey }> = [
  { value: 'spam', label: 'reasonSpam' },
  { value: 'harassment', label: 'reasonHarassment' },
  { value: 'impersonation', label: 'reasonImpersonation' },
  { value: 'inappropriate_content', label: 'reasonContent' },
  { value: 'other', label: 'reasonOther' },
];

export function ProfilesScreen() {
  const { locale } = useAuth();
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);
  const [query, setQuery] = useState('');
  const [profiles, setProfiles] = useState<UserSummary[]>([]);
  const [selected, setSelected] = useState<PublicProfile | null>(null);
  const [relationships, setRelationships] = useState<{ title: string; users: UserSummary[] } | null>(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [reporting, setReporting] = useState(false);
  const [reportReason, setReportReason] = useState<ReportReason>('other');
  const [reportDetails, setReportDetails] = useState('');

  const loadProfiles = useCallback(async (search = '') => {
    setLoading(true);
    setError('');
    try {
      const response = await api.listProfiles(search);
      setProfiles(response.data);
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setLoading(false);
    }
  }, [t]);

  useEffect(() => { void loadProfiles(); }, [loadProfiles]);

  async function openProfile(uid: string) {
    setLoading(true);
    setError('');
    try {
      setSelected(await api.getProfile(uid));
      setRelationships(null);
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setLoading(false);
    }
  }

  async function toggleFollow() {
    if (!selected) return;
    setBusy(true);
    try {
      const result = await api.toggleFollow(selected.uid);
      setSelected({
        ...selected,
        statistics: { ...selected.statistics, followers_count: result.followers_count },
        permissions: { ...selected.permissions, is_following: result.following },
      });
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setBusy(false);
    }
  }

  async function loadRelationships(kind: 'followers' | 'following') {
    if (!selected) return;
    setBusy(true);
    try {
      const response = kind === 'followers'
        ? await api.listFollowers(selected.uid)
        : await api.listFollowing(selected.uid);
      setRelationships({ title: t(kind), users: response.data });
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setBusy(false);
    }
  }

  function confirmBlock() {
    if (!selected) return;
    if (selected.permissions.is_blocked) {
      void changeBlock(false);
      return;
    }
    Alert.alert(t('block'), t('confirmBlock'), [
      { text: t('cancel'), style: 'cancel' },
      { text: t('block'), style: 'destructive', onPress: () => void changeBlock(true) },
    ]);
  }

  async function changeBlock(blocked: boolean) {
    if (!selected) return;
    setBusy(true);
    try {
      if (blocked) {
        await api.blockUser(selected.uid);
        setSelected(null);
        await loadProfiles(query);
      } else {
        await api.unblockUser(selected.uid);
        setSelected({ ...selected, permissions: { ...selected.permissions, is_blocked: false } });
      }
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setBusy(false);
    }
  }

  async function submitReport() {
    if (!selected) return;
    setBusy(true);
    try {
      await api.reportUser(selected.uid, reportReason, reportDetails);
      setReporting(false);
      setReportDetails('');
      Alert.alert(t('report'), t('reportSent'));
    } catch (caught) {
      setError(apiErrorMessage(caught, t('error')));
    } finally {
      setBusy(false);
    }
  }

  if (loading && !selected) return <Loading label={t('loading')} />;

  if (selected) {
    const stats = selected.statistics;
    return (
      <Screen>
        <PrimaryButton label={`← ${t('back')}`} tone="secondary" onPress={() => { setSelected(null); setRelationships(null); setReporting(false); }} />
        <View style={styles.hero}>
          {selected.header_url ? <Image source={{ uri: selected.header_url }} style={styles.headerImage} /> : <View style={styles.headerFallback} />}
          <Avatar user={selected} large />
        </View>
        <View>
          <Text style={sharedStyles.heading}>{selected.name}</Text>
          <Text style={sharedStyles.muted}>@{selected.uid}</Text>
        </View>
        <Text style={sharedStyles.body}>{selected.bio || t('noBio')}</Text>

        <View style={styles.actionRow}>
          {selected.permissions.follow ? <PrimaryButton disabled={busy} label={t(selected.permissions.is_following ? 'unfollow' : 'follow')} onPress={() => void toggleFollow()} /> : null}
          {selected.permissions.block ? <PrimaryButton disabled={busy} tone="danger" label={t(selected.permissions.is_blocked ? 'unblock' : 'block')} onPress={confirmBlock} /> : null}
          {selected.permissions.report ? <PrimaryButton disabled={busy} tone="secondary" label={t('report')} onPress={() => setReporting((value) => !value)} /> : null}
        </View>

        {reporting ? (
          <Card>
            <Text style={sharedStyles.subheading}>{t('reportReason')}</Text>
            <View style={styles.chips}>{reportReasons.map((reason) => <Chip key={reason.value} label={t(reason.label)} selected={reportReason === reason.value} onPress={() => setReportReason(reason.value)} />)}</View>
            <Field label={t('reportDetails')} value={reportDetails} multiline maxLength={2000} onChangeText={setReportDetails} />
            <PrimaryButton disabled={busy} tone="danger" label={t('report')} onPress={() => void submitReport()} />
          </Card>
        ) : null}

        {error ? <Notice message={error} error /> : null}
        <Text style={sharedStyles.subheading}>{t('activity')}</Text>
        <View style={styles.stats}>
          <Stat label={t('completedCount')} value={stats.completed_count} />
          <Stat label={t('reviews')} value={stats.review_count} />
          <Stat label={t('averageRating')} value={stats.average_rating ?? '-'} />
          <Stat label={t('requestsPosted')} value={stats.help_requests_count} />
          <Stat label={t('applicationsCount')} value={stats.applications_count} />
          <Stat label={t('posts')} value={stats.tweets_count} />
          <Stat label={t('likes')} value={stats.received_likes_count} />
          <Pressable onPress={() => void loadRelationships('followers')}><Stat label={t('followers')} value={stats.followers_count} /></Pressable>
          <Pressable onPress={() => void loadRelationships('following')}><Stat label={t('following')} value={stats.following_count} /></Pressable>
        </View>

        {relationships ? (
          <Card>
            <Text style={sharedStyles.subheading}>{relationships.title}</Text>
            {relationships.users.map((user) => <UserRow key={user.id} user={user} onPress={() => void openProfile(user.uid)} />)}
            {relationships.users.length === 0 ? <Text style={sharedStyles.muted}>{t('noProfiles')}</Text> : null}
          </Card>
        ) : null}

        <Card>
          <Text style={sharedStyles.subheading}>{t('supportedLanguages')}</Text>
          <Text style={sharedStyles.body}>{selected.supported_languages.join(', ') || '-'}</Text>
          <Text style={sharedStyles.subheading}>{t('residence')}</Text>
          <Text style={sharedStyles.body}>{selected.residence_prefecture || '-'}</Text>
        </Card>

        {selected.social_links.length ? (
          <Card>
            <Text style={sharedStyles.subheading}>{t('socialLinks')}</Text>
            {selected.social_links.map((link) => <PrimaryButton key={link.service} tone="secondary" label={link.label} onPress={() => void Linking.openURL(link.url)} />)}
          </Card>
        ) : null}
      </Screen>
    );
  }

  return (
    <Screen>
      <Text style={sharedStyles.heading}>{t('profiles')}</Text>
      <Field label={t('profileSearch')} value={query} onChangeText={setQuery} returnKeyType="search" onSubmitEditing={() => void loadProfiles(query)} />
      <PrimaryButton label={t('search')} onPress={() => void loadProfiles(query)} />
      {error ? <Notice message={error} error /> : null}
      {profiles.map((profile) => <UserRow key={profile.id} user={profile} onPress={() => void openProfile(profile.uid)} />)}
      {!loading && profiles.length === 0 ? <Text style={sharedStyles.muted}>{t('noProfiles')}</Text> : null}
    </Screen>
  );
}

function Avatar({ user, large = false }: { user: Pick<UserSummary, 'name' | 'avatar_url'>; large?: boolean }) {
  const style = large ? styles.avatarLarge : styles.avatar;
  return user.avatar_url
    ? <Image source={{ uri: user.avatar_url }} style={style} />
    : <View style={[style, styles.avatarFallback]}><Text style={large ? styles.avatarInitialLarge : styles.avatarInitial}>{user.name.slice(0, 1)}</Text></View>;
}

function UserRow({ user, onPress }: { user: UserSummary; onPress(): void }) {
  return (
    <Pressable onPress={onPress} style={({ pressed }) => [styles.userRow, pressed && styles.pressed]}>
      <Avatar user={user} />
      <View style={styles.userText}><Text style={styles.userName}>{user.name}</Text><Text style={sharedStyles.muted}>@{user.uid}</Text><Text numberOfLines={1} style={sharedStyles.muted}>{user.bio}</Text></View>
      <Text style={styles.chevron}>›</Text>
    </Pressable>
  );
}

function Chip({ label, selected, onPress }: { label: string; selected: boolean; onPress(): void }) {
  return <Pressable onPress={onPress} style={[styles.chip, selected && styles.chipSelected]}><Text style={[styles.chipText, selected && styles.chipTextSelected]}>{label}</Text></Pressable>;
}

function Stat({ label, value }: { label: string; value: string | number }) {
  return <View style={styles.stat}><Text style={styles.statValue}>{value}</Text><Text style={styles.statLabel}>{label}</Text></View>;
}

const styles = StyleSheet.create({
  hero: { height: 170, marginHorizontal: -20, marginTop: -16, marginBottom: 32 },
  headerImage: { backgroundColor: colors.overlay, height: 140, width: '100%' },
  headerFallback: { backgroundColor: colors.primary, height: 140 },
  avatar: { borderRadius: 28, height: 56, width: 56 },
  avatarLarge: { borderColor: colors.surface, borderRadius: 45, borderWidth: 4, bottom: -30, height: 90, left: 20, position: 'absolute', width: 90 },
  avatarFallback: { alignItems: 'center', backgroundColor: colors.overlay, justifyContent: 'center' },
  avatarInitial: { color: colors.primaryDark, fontSize: 20, fontWeight: '800' },
  avatarInitialLarge: { color: colors.primaryDark, fontSize: 32, fontWeight: '800' },
  userRow: { alignItems: 'center', backgroundColor: colors.surface, borderColor: colors.border, borderRadius: 14, borderWidth: 1, flexDirection: 'row', gap: 12, padding: 12 },
  userText: { flex: 1 }, userName: { color: colors.text, fontSize: 17, fontWeight: '800' }, chevron: { color: colors.muted, fontSize: 30 }, pressed: { opacity: 0.55 },
  actionRow: { gap: 10 }, chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { borderColor: colors.border, borderRadius: 999, borderWidth: 1, paddingHorizontal: 12, paddingVertical: 8 }, chipSelected: { backgroundColor: colors.primary, borderColor: colors.primary }, chipText: { color: colors.muted, fontWeight: '700' }, chipTextSelected: { color: '#fff' },
  stats: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 }, stat: { alignItems: 'center', backgroundColor: colors.surface, borderColor: colors.border, borderRadius: 12, borderWidth: 1, minWidth: 100, padding: 10 }, statValue: { color: colors.text, fontSize: 19, fontWeight: '800' }, statLabel: { color: colors.muted, fontSize: 11 },
});
