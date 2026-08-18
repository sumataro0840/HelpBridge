import { useI18n } from '../i18n/I18nContext';
import type { HelpRequestStatus } from '../types';

export function StatusBadge({ status }: { status: HelpRequestStatus }) {
    const { t } = useI18n();

    const colors: Record<HelpRequestStatus, string> = {
        open: 'bg-green-100 text-green-800',
        matched: 'bg-blue-100 text-blue-800',
        completed: 'bg-gray-200 text-gray-800',
        closed: 'bg-amber-100 text-amber-800',
    };

    return (
        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${colors[status]}`}>
            {t(`status_${status}`)}
        </span>
    );
}
