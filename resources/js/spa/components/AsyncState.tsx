import { useI18n } from '../i18n/I18nContext';

export function LoadingState() {
    const { t } = useI18n();

    return (
        <div className="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600 shadow-sm" role="status">
            {t('loading')}
        </div>
    );
}

export function ErrorState({ retry, message }: { retry?: () => void; message?: string }) {
    const { t } = useI18n();

    return (
        <div className="rounded-lg border border-red-200 bg-red-50 p-6 text-center text-red-800" role="alert">
            <p>{message ?? t('load_failed')}</p>
            {retry && (
                <button
                    type="button"
                    onClick={retry}
                    className="mt-4 rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800"
                >
                    {t('retry')}
                </button>
            )}
        </div>
    );
}
