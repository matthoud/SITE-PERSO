import { Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import {
    serviceTone,
    StatusDot,
    StatusLabel,
} from '@/components/portal/status';
import type { Tone } from '@/components/portal/status';
import IncidentItem from '@/components/services/incident-item';
import ServiceMeta from '@/components/services/service-meta';
import UptimeBar, { formatPercent } from '@/components/services/uptime-bar';
import { cn } from '@/lib/utils';
import type { ServiceIncident, ServiceSummary } from '@/types';

type Props = {
    overall: { value: string; label: string };
    groups: { name: string | null; services: ServiceSummary[] }[];
    incidents: ServiceIncident[];
};

const overallTone: Record<string, Tone> = {
    operational: 'ok',
    degraded: 'warn',
    down: 'down',
    maintenance: 'info',
    unknown: 'muted',
    none: 'muted',
};

function ServiceRow({ service }: { service: ServiceSummary }) {
    return (
        <li className="flex flex-col gap-3 border-b border-separator px-5 py-4 last:border-b-0">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <StatusDot tone={serviceTone[service.status.value]} />
                <Link
                    href={service.href}
                    className="font-medium text-foreground hover:text-primary"
                >
                    {service.name}
                </Link>
                {service.public_url && (
                    <a
                        href={service.public_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-muted-foreground hover:text-foreground"
                        aria-label={`Ouvrir ${service.name} (nouvel onglet)`}
                    >
                        <ExternalLink className="size-3.5" aria-hidden />
                    </a>
                )}
                <StatusLabel
                    tone={serviceTone[service.status.value]}
                    className="ml-auto text-[13px] font-normal"
                >
                    {service.status.label}
                </StatusLabel>
            </div>
            {service.description && (
                <p className="m-0 text-sm text-foreground-soft">
                    {service.description}
                </p>
            )}
            {service.days.length > 0 && (
                <UptimeBar
                    days={service.days}
                    label={`Disponibilité de ${service.name} sur ${service.days.length} jours : ${service.uptime_90 === null ? 'inconnue' : formatPercent(service.uptime_90)}`}
                />
            )}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <ServiceMeta service={service} />
                {service.uptime_90 !== null && (
                    <span className="font-mono text-xs text-foreground-soft">
                        {formatPercent(service.uptime_90)} sur 90 jours
                    </span>
                )}
            </div>
        </li>
    );
}

export default function ServicesIndex({ overall, groups, incidents }: Props) {
    const ongoing = incidents.filter((incident) => incident.ended_at === null);
    const resolved = incidents.filter((incident) => incident.ended_at !== null);
    const tone = overallTone[overall.value] ?? 'muted';

    return (
        <div className="flex flex-col gap-10 pt-8">
            <header className="flex flex-col gap-3">
                <div className="font-mono text-[13px] text-primary">
                    /services
                </div>
                <h1 className="m-0 text-4xl sm:text-5xl">Services</h1>
                <p className="m-0 max-w-2xl text-foreground-soft">
                    Les services hébergés sur mon infrastructure et leur état.
                </p>
            </header>

            {overall.value !== 'none' && (
                <div
                    role="status"
                    className={cn(
                        'flex items-center gap-3 rounded-xl border px-5 py-4',
                        tone === 'ok'
                            ? 'border-status-ok/30 bg-status-ok/5'
                            : 'border-border bg-card',
                    )}
                >
                    <StatusLabel tone={tone} className="text-base">
                        {overall.label}
                    </StatusLabel>
                </div>
            )}

            {ongoing.length > 0 && (
                <section
                    aria-labelledby="incidents-en-cours"
                    className="flex flex-col gap-3"
                >
                    <h2 id="incidents-en-cours" className="m-0 text-2xl">
                        Incidents en cours
                    </h2>
                    <ul className="m-0 flex list-none flex-col gap-3 p-0">
                        {ongoing.map((incident) => (
                            <IncidentItem
                                key={incident.id}
                                incident={incident}
                            />
                        ))}
                    </ul>
                </section>
            )}

            {groups.length === 0 ? (
                <p className="text-muted-foreground">
                    Aucun service publié pour le moment.
                </p>
            ) : (
                groups.map((group) => (
                    <section
                        key={group.name ?? 'sans-categorie'}
                        aria-label={group.name ?? 'Autres services'}
                        className="flex flex-col gap-3"
                    >
                        {(group.name || groups.length > 1) && (
                            <h2 className="m-0 text-2xl">
                                {group.name ?? 'Autres services'}
                            </h2>
                        )}
                        <ul className="m-0 list-none rounded-xl border border-border bg-card p-0">
                            {group.services.map((service) => (
                                <ServiceRow
                                    key={service.id}
                                    service={service}
                                />
                            ))}
                        </ul>
                    </section>
                ))
            )}

            {resolved.length > 0 && (
                <section
                    aria-labelledby="incidents-recents"
                    className="flex flex-col gap-3"
                >
                    <h2 id="incidents-recents" className="m-0 text-2xl">
                        Incidents des 14 derniers jours
                    </h2>
                    <ul className="m-0 flex list-none flex-col gap-3 p-0">
                        {resolved.map((incident) => (
                            <IncidentItem
                                key={incident.id}
                                incident={incident}
                            />
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
