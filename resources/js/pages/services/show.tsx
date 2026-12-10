import { Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { serviceTone, StatusLabel } from '@/components/portal/status';
import IncidentItem from '@/components/services/incident-item';
import ServiceMeta from '@/components/services/service-meta';
import UptimeBar, { formatPercent } from '@/components/services/uptime-bar';
import { formatDuration } from '@/lib/format';
import type { ServiceIncident, ServiceSummary } from '@/types';

type Props = {
    service: ServiceSummary & {
        uptime: { days_30: number | null; days_90: number | null };
        avg_response_ms: number | null;
    };
    incidents: ServiceIncident[];
};

export default function ServiceShow({ service, incidents }: Props) {
    const stats = [
        service.uptime.days_30 !== null
            ? {
                  label: 'disponibilité sur 30 jours',
                  value: formatPercent(service.uptime.days_30),
              }
            : null,
        service.uptime.days_90 !== null
            ? {
                  label: 'disponibilité sur 90 jours',
                  value: formatPercent(service.uptime.days_90),
              }
            : null,
        service.avg_response_ms !== null
            ? {
                  label: 'temps de réponse moyen',
                  value: formatDuration(service.avg_response_ms),
              }
            : null,
    ].filter((stat) => stat !== null);

    return (
        <div className="flex flex-col gap-10 pt-8">
            <nav
                aria-label="Fil d'Ariane"
                className="text-sm text-muted-foreground"
            >
                <Link href="/services" className="hover:text-foreground">
                    ← Tous les services
                </Link>
            </nav>

            <header className="flex flex-col gap-4">
                <StatusLabel
                    tone={serviceTone[service.status.value]}
                    className="text-sm"
                >
                    {service.status.label}
                </StatusLabel>
                <h1 className="m-0 text-4xl sm:text-5xl">{service.name}</h1>
                {service.description && (
                    <p className="m-0 max-w-3xl text-lg text-foreground-soft">
                        {service.description}
                    </p>
                )}
                <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                    {service.category && (
                        <span className="font-mono text-xs text-muted-foreground">
                            {service.category}
                        </span>
                    )}
                    <ServiceMeta service={service} />
                </div>
                {service.public_url && (
                    <div className="pt-1">
                        <a
                            href={service.public_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex min-h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            Ouvrir le service
                            <ExternalLink className="size-4" aria-hidden />
                        </a>
                    </div>
                )}
            </header>

            {(stats.length > 0 || service.days.length > 0) && (
                <section
                    aria-labelledby="disponibilite"
                    className="flex flex-col gap-4"
                >
                    <h2 id="disponibilite" className="m-0 text-2xl">
                        Disponibilité
                    </h2>
                    {stats.length > 0 && (
                        <dl className="m-0 grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-3">
                            {stats.map((stat) => (
                                <div
                                    key={stat.label}
                                    className="rounded-xl border border-border bg-card px-4 py-3"
                                >
                                    <dd className="m-0 font-display text-2xl">
                                        {stat.value}
                                    </dd>
                                    <dt className="text-xs text-muted-foreground">
                                        {stat.label}
                                    </dt>
                                </div>
                            ))}
                        </dl>
                    )}
                    {service.days.length > 0 && (
                        <UptimeBar
                            days={service.days}
                            label={`Disponibilité jour par jour sur ${service.days.length} jours`}
                            className="rounded-xl border border-border bg-card p-4"
                        />
                    )}
                </section>
            )}

            {service.monitoring === 'manual' && service.days.length === 0 && (
                <p className="m-0 max-w-2xl text-sm text-muted-foreground">
                    Ce service n'est pas surveillé automatiquement : son état
                    est mis à jour à la main.
                </p>
            )}

            <section
                aria-labelledby="historique"
                className="flex flex-col gap-3"
            >
                <h2 id="historique" className="m-0 text-2xl">
                    Incidents des 90 derniers jours
                </h2>
                {incidents.length > 0 ? (
                    <ul className="m-0 flex list-none flex-col gap-3 p-0">
                        {incidents.map((incident) => (
                            <IncidentItem
                                key={incident.id}
                                incident={incident}
                                showService={false}
                            />
                        ))}
                    </ul>
                ) : (
                    <p className="m-0 text-sm text-muted-foreground">
                        Aucun incident signalé.
                    </p>
                )}
            </section>
        </div>
    );
}
