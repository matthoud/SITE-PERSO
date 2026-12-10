import { Link } from '@inertiajs/react';
import { serviceTone, StatusLabel } from '@/components/portal/status';
import type { ServiceIncident } from '@/types';

const dateTime = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'long',
    hour: '2-digit',
    minute: '2-digit',
});

function duration(from: string, to: string): string {
    const minutes = Math.max(
        1,
        Math.round((new Date(to).getTime() - new Date(from).getTime()) / 60000),
    );
    const hours = Math.floor(minutes / 60);

    if (hours >= 24) {
        return `${Math.floor(hours / 24)} j ${hours % 24} h`;
    }

    return hours > 0 ? `${hours} h ${minutes % 60} min` : `${minutes} min`;
}

export default function IncidentItem({
    incident,
    showService = true,
}: {
    incident: ServiceIncident;
    showService?: boolean;
}) {
    const ongoing = incident.ended_at === null;

    return (
        <li className="flex flex-col gap-1.5 rounded-xl border border-border bg-card p-4">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <StatusLabel
                    tone={
                        ongoing ? serviceTone[incident.status.value] : 'muted'
                    }
                >
                    {ongoing ? `${incident.status.label} · en cours` : 'Résolu'}
                </StatusLabel>
                {showService && incident.service && (
                    <Link
                        href={incident.service.href}
                        className="text-sm text-foreground-soft hover:text-primary"
                    >
                        {incident.service.name}
                    </Link>
                )}
            </div>
            <div className="font-medium">{incident.title}</div>
            {incident.note && (
                <p className="m-0 text-sm whitespace-pre-line text-foreground-soft">
                    {incident.note}
                </p>
            )}
            <div className="font-mono text-xs text-muted-foreground">
                <time dateTime={incident.started_at}>
                    {dateTime.format(new Date(incident.started_at))}
                </time>
                {incident.ended_at && (
                    <>
                        {' → '}
                        <time dateTime={incident.ended_at}>
                            {dateTime.format(new Date(incident.ended_at))}
                        </time>
                        {` · ${duration(incident.started_at, incident.ended_at)}`}
                    </>
                )}
            </div>
        </li>
    );
}
