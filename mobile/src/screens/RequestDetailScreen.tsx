import { useCallback, useEffect, useMemo, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { api, apiErrorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { Card, Field, Loading, Notice, PrimaryButton, Screen, sharedStyles } from '../components/ui';
import { translate, type TranslationKey } from '../i18n';
import { colors } from '../theme';
import type { HelpRequest, Message } from '../types';

const statusKeys: Record<HelpRequest['status'], TranslationKey> = {
  open: 'statusOpen',
  matched: 'statusMatched',
  completed: 'statusCompleted',
  closed: 'statusClosed',
};

export function RequestDetailScreen({ requestId, onBack }: { requestId: number; onBack(): void }) {
  const { locale } = useAuth();
  const [request, setRequest] = useState<HelpRequest | null>(null);
  const [messages, setMessages] = useState<Message[]>([]);
  const [applicationComment, setApplicationComment] = useState('');
  const [message, setMessage] = useState('');
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const t = useMemo(() => (key: TranslationKey) => translate(locale, key), [locale]);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [requestResponse, messageResponse] = await Promise.all([
        api.getHelpRequest(requestId),
        api.listPublicMessages(requestId),
      ]);
      setRequest(requestResponse);
      setMessages(messageResponse.data);
    } catch (loadError) {
      setError(apiErrorMessage(loadError, t('error')));
    } finally {
      setLoading(false);
    }
  }, [requestId, t]);

  useEffect(() => {
    void load();
  }, [load]);

  async function runAction(action: () => Promise<unknown>, successKey: TranslationKey): Promise<boolean> {
    setBusy(true);
    setError('');
    setNotice('');
    try {
      await action();
      setNotice(t(successKey));
      await load();
      return true;
    } catch (actionError) {
      setError(apiErrorMessage(actionError, t('error')));
      return false;
    } finally {
      setBusy(false);
    }
  }

  if (loading && !request) {
    return <Loading label={t('loading')} />;
  }

  if (!request) {
    return (
      <Screen>
        <PrimaryButton label={t('back')} tone="secondary" onPress={onBack} />
        {error ? <Notice message={error} error /> : null}
        <PrimaryButton label={t('retry')} onPress={() => void load()} />
      </Screen>
    );
  }

  return (
    <Screen>
      <View style={styles.topRow}>
        <View style={styles.backButton}><PrimaryButton label={t('back')} tone="secondary" onPress={onBack} /></View>
        <Text style={styles.status}>{t(statusKeys[request.status])}</Text>
      </View>
      <Text style={sharedStyles.heading}>{request.title}</Text>
      <Card>
        <Text style={sharedStyles.body}>{request.description}</Text>
        <Text style={sharedStyles.muted}>{t('location')}: {request.location}</Text>
        <Text style={sharedStyles.muted}>{t('preferredDatetime')}: {new Date(request.preferred_datetime).toLocaleString(locale.replace('_', '-'))}</Text>
        <Text style={sharedStyles.muted}>{t('language')}: {request.language}</Text>
        <Text style={styles.reward}>¥{request.reward.toLocaleString()}</Text>
        {request.requester ? <Text style={sharedStyles.muted}>{t('requester')}: {request.requester.name}</Text> : null}
      </Card>

      {notice ? <Notice message={notice} /> : null}
      {error ? <Notice message={error} error /> : null}

      {request.permissions.apply ? (
        <Card>
          <Text style={sharedStyles.subheading}>{t('apply')}</Text>
          <Field label={t('applicationComment')} value={applicationComment} onChangeText={setApplicationComment} multiline />
          <PrimaryButton
            label={busy ? t('loading') : t('apply')}
            disabled={busy}
            onPress={() => void (async () => {
              if (await runAction(() => api.apply(request.id, applicationComment.trim()), 'applied')) {
                setApplicationComment('');
              }
            })()}
          />
        </Card>
      ) : request.current_user_application ? (
        <Notice message={t('alreadyApplied')} />
      ) : null}

      {request.permissions.complete ? (
        <PrimaryButton
          label={busy ? t('loading') : t('complete')}
          disabled={busy}
          onPress={() => void runAction(() => api.completeHelpRequest(request.id), 'completed')}
        />
      ) : null}

      <View style={sharedStyles.section}>
        <Text style={sharedStyles.subheading}>{t('messages')}</Text>
        {messages.length === 0 ? <Text style={sharedStyles.muted}>{t('noMessages')}</Text> : messages.map((item) => (
          <Card key={item.id}>
            <Text style={styles.sender}>{item.sender?.name ?? t('account')}</Text>
            <Text style={sharedStyles.body}>{item.body}</Text>
          </Card>
        ))}
        <Field label={t('message')} value={message} onChangeText={setMessage} multiline />
        <PrimaryButton
          label={busy ? t('loading') : t('send')}
          disabled={busy || !message.trim()}
          onPress={() => void (async () => {
            if (await runAction(() => api.createPublicMessage(request.id, message.trim()), 'messageSent')) {
              setMessage('');
            }
          })()}
        />
      </View>
    </Screen>
  );
}

const styles = StyleSheet.create({
  topRow: { alignItems: 'center', flexDirection: 'row', justifyContent: 'space-between' },
  backButton: { minWidth: 96 },
  status: { backgroundColor: colors.overlay, borderRadius: 999, color: colors.primaryDark, fontSize: 13, fontWeight: '800', overflow: 'hidden', paddingHorizontal: 12, paddingVertical: 7 },
  reward: { color: colors.primary, fontSize: 22, fontWeight: '900' },
  sender: { color: colors.primaryDark, fontSize: 14, fontWeight: '800' },
});
