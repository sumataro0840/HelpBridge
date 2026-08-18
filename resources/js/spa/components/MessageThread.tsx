import { useState, type FormEvent } from 'react';
import { useI18n } from '../i18n/I18nContext';
import type { Message } from '../types';

export function MessageThread({
    messages,
    onUpdate,
    onDelete,
}: {
    messages: Message[];
    onUpdate: (message: Message, body: string) => Promise<void>;
    onDelete: (message: Message) => Promise<void>;
}) {
    const { t, formatDateTime } = useI18n();
    const [editingId, setEditingId] = useState<number | null>(null);
    const [editBody, setEditBody] = useState('');
    const [actingId, setActingId] = useState<number | null>(null);
    const [actionError, setActionError] = useState<string | null>(null);

    const submitEdit = async (event: FormEvent<HTMLFormElement>, message: Message) => {
        event.preventDefault();
        setActingId(message.id);
        setActionError(null);
        try {
            await onUpdate(message, editBody);
            setEditingId(null);
            setEditBody('');
        } catch {
            setActionError(t('unexpected_error'));
        } finally {
            setActingId(null);
        }
    };

    const remove = async (message: Message) => {
        if (!window.confirm(t('confirm_delete_message'))) return;
        setActingId(message.id);
        setActionError(null);
        try {
            await onDelete(message);
        } catch {
            setActionError(t('unexpected_error'));
        } finally {
            setActingId(null);
        }
    };

    if (messages.length === 0) {
        return (
            <div className="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600 shadow-sm">
                {t('no_messages')}
            </div>
        );
    }

    return (
        <div className="space-y-3">
            {actionError && <div className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{actionError}</div>}
            {messages.map((message) => (
                <article key={message.id} className="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <span className="font-semibold text-gray-800">{message.sender?.name ?? t('not_set')}</span>
                        <span className="text-gray-500">{formatDateTime(message.created_at)}</span>
                    </div>

                    {editingId === message.id ? (
                        <form onSubmit={(event) => void submitEdit(event, message)} className="mt-3">
                            <textarea
                                required
                                rows={4}
                                value={editBody}
                                onChange={(event) => setEditBody(event.target.value)}
                                className="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            />
                            <div className="mt-3 flex gap-3">
                                <button
                                    type="submit"
                                    disabled={actingId === message.id}
                                    className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                                >
                                    {t('save')}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setEditingId(null)}
                                    className="text-sm font-semibold text-gray-600 hover:text-blue-700"
                                >
                                    {t('cancel')}
                                </button>
                            </div>
                        </form>
                    ) : (
                        <>
                            <p className="mt-3 whitespace-pre-line text-gray-700">{message.body}</p>
                            {message.permissions.update && (
                                <div className="mt-3 flex gap-4 text-sm">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditingId(message.id);
                                            setEditBody(message.body);
                                        }}
                                        className="font-semibold text-blue-700 hover:text-blue-800"
                                    >
                                        {t('edit')}
                                    </button>
                                    <button
                                        type="button"
                                        disabled={actingId === message.id}
                                        onClick={() => void remove(message)}
                                        className="font-semibold text-red-700 hover:text-red-800 disabled:opacity-60"
                                    >
                                        {t('delete')}
                                    </button>
                                </div>
                            )}
                        </>
                    )}
                </article>
            ))}
        </div>
    );
}
