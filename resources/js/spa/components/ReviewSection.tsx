import { useState, type FormEvent } from 'react';
import { ApiError, api } from '../api/client';
import { useI18n } from '../i18n/I18nContext';
import type { HelpRequest, Review } from '../types';

export function ReviewSection({
    helpRequest,
    onChange,
}: {
    helpRequest: HelpRequest;
    onChange: (reviews: Review[], canReview: boolean) => void;
}) {
    const { t, formatDateTime } = useI18n();
    const reviews = helpRequest.reviews ?? [];
    const [rating, setRating] = useState(5);
    const [comment, setComment] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [editRating, setEditRating] = useState(5);
    const [editComment, setEditComment] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [messageKey, setMessageKey] = useState<string | null>(null);

    const create = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSubmitting(true);
        setError(null);
        try {
            const review = await api.createReview(helpRequest.id, { rating, comment });
            onChange([...reviews, review], false);
            setRating(5);
            setComment('');
            setMessageKey('review_created');
        } catch (caught) {
            setError(caught instanceof ApiError && caught.status === 422 ? t('validation_failed') : t('unexpected_error'));
        } finally {
            setSubmitting(false);
        }
    };

    const update = async (event: FormEvent<HTMLFormElement>, review: Review) => {
        event.preventDefault();
        setSubmitting(true);
        setError(null);
        try {
            const updated = await api.updateReview(review.id, { rating: editRating, comment: editComment });
            onChange(reviews.map((item) => item.id === updated.id ? updated : item), helpRequest.permissions.review);
            setEditingId(null);
            setMessageKey('review_updated');
        } catch (caught) {
            setError(caught instanceof ApiError && caught.status === 422 ? t('validation_failed') : t('unexpected_error'));
        } finally {
            setSubmitting(false);
        }
    };

    const remove = async (review: Review) => {
        if (!window.confirm(t('confirm_delete_review'))) return;
        setSubmitting(true);
        setError(null);
        try {
            await api.deleteReview(review.id);
            onChange(reviews.filter((item) => item.id !== review.id), true);
            setMessageKey('review_deleted');
        } catch {
            setError(t('unexpected_error'));
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <section className="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div className="flex items-center justify-between gap-3">
                <h2 className="text-lg font-semibold text-gray-900">{t('reviews')}</h2>
                <span className="text-sm text-gray-500">{reviews.length}{t('count_suffix')}</span>
            </div>

            {(messageKey || error) && (
                <div className={`mt-4 rounded-md border px-4 py-3 text-sm ${error ? 'border-red-200 bg-red-50 text-red-800' : 'border-blue-200 bg-blue-50 text-blue-800'}`}>
                    {error ?? (messageKey ? t(messageKey) : '')}
                </div>
            )}

            <div className="mt-5 space-y-4">
                {reviews.map((review) => (
                    <article key={review.id} className="rounded-md border border-gray-200 p-4">
                        {editingId === review.id ? (
                            <form onSubmit={(event) => void update(event, review)} className="space-y-4">
                                <RatingField value={editRating} onChange={setEditRating} />
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('comment')}
                                    <textarea rows={4} value={editComment} onChange={(event) => setEditComment(event.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                </label>
                                <div className="flex gap-3">
                                    <button type="submit" disabled={submitting} className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{t('save')}</button>
                                    <button type="button" onClick={() => setEditingId(null)} className="text-sm font-semibold text-gray-600 hover:text-blue-700">{t('cancel')}</button>
                                </div>
                            </form>
                        ) : (
                            <>
                                <p className="text-sm text-gray-600">
                                    {t('review_from_to', {
                                        reviewer: review.reviewer?.name ?? t('not_set'),
                                        reviewee: review.reviewee?.name ?? t('not_set'),
                                    })}
                                </p>
                                <p className="mt-2 text-xl font-bold text-blue-700">{review.rating} / 5</p>
                                {review.comment && <p className="mt-3 whitespace-pre-line text-gray-700">{review.comment}</p>}
                                <p className="mt-2 text-xs text-gray-500">{formatDateTime(review.created_at)}</p>
                                {review.permissions.update && (
                                    <div className="mt-3 flex gap-4 text-sm">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setEditingId(review.id);
                                                setEditRating(review.rating);
                                                setEditComment(review.comment ?? '');
                                            }}
                                            className="font-semibold text-blue-700"
                                        >
                                            {t('edit')}
                                        </button>
                                        <button type="button" disabled={submitting} onClick={() => void remove(review)} className="font-semibold text-red-700 disabled:opacity-60">
                                            {t('delete')}
                                        </button>
                                    </div>
                                )}
                            </>
                        )}
                    </article>
                ))}
                {reviews.length === 0 && <p className="rounded-md bg-gray-50 p-4 text-center text-sm text-gray-600">{t('no_reviews')}</p>}
            </div>

            {helpRequest.permissions.review && (
                <form onSubmit={create} className="mt-6 space-y-4 border-t border-gray-100 pt-5">
                    <h3 className="font-semibold text-gray-900">{t('write_review')}</h3>
                    <RatingField value={rating} onChange={setRating} />
                    <label className="block text-sm font-medium text-gray-700">
                        {t('comment')}
                        <textarea rows={4} value={comment} onChange={(event) => setComment(event.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </label>
                    <button type="submit" disabled={submitting} className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                        {submitting ? t('loading') : t('save')}
                    </button>
                </form>
            )}
        </section>
    );
}

function RatingField({ value, onChange }: { value: number; onChange: (rating: number) => void }) {
    const { t } = useI18n();

    return (
        <label className="block text-sm font-medium text-gray-700">
            {t('rating')}
            <select value={value} onChange={(event) => onChange(Number(event.target.value))} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                {[5, 4, 3, 2, 1].map((rating) => <option key={rating} value={rating}>{rating}</option>)}
            </select>
        </label>
    );
}
