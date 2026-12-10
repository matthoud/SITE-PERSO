import { formatDuration, formatSince } from '@/lib/format';
import type { ServiceSummary } from '@/types';

/** « statut manuel · vérifié il y a 3 min · 182 ms » */
export default function ServiceMeta({ service }: { service: ServiceSummary }) {
    const parts = [
        service.monitoring === 'manual' ? 'statut manuel' : null,
        service.last_checked_at
            ? `vérifié il y a ${formatSince(service.last_checked_at)}`
            : null,
        service.response_ms !== null
            ? formatDuration(service.response_ms)
            : null,
    ].filter(Boolean);

    return parts.length > 0 ? (
        <span className="font-mono text-xs text-muted-foreground">
            {parts.join(' · ')}
        </span>
    ) : null;
}
